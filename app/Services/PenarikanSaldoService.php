<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\PenarikanSaldo;
use App\Models\Saldo;
use App\Models\TukarSaldo;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenarikanSaldoService
{
    public function ajukan(int $userId, array $data): TukarSaldo|PenarikanSaldo
    {
        if (Schema::hasTable('saldo_nasabah') && Schema::hasTable('tukar_saldo')) {
            return DB::transaction(function () use ($userId, $data) {
                $saldo = DB::table('saldo_nasabah')
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if (! $saldo) {
                    throw ValidationException::withMessages([
                        'jumlah_tarik' => 'Saldo tersedia tidak mencukupi.',
                    ]);
                }

                $hasActiveRequest = TukarSaldo::where('nasabah_id', $userId)
                    ->whereIn('status', ['MENUNGGU', 'DIPROSES'])
                    ->exists();

                if ($hasActiveRequest) {
                    throw ValidationException::withMessages([
                        'penarikan' => 'Masih ada permintaan tukar saldo yang sedang diproses.',
                    ]);
                }

                $jumlah = (int) $data['jumlah_tarik'];

                if ((int) $saldo->tersedia < $jumlah) {
                    throw ValidationException::withMessages([
                        'jumlah_tarik' => 'Saldo tersedia tidak mencukupi.',
                    ]);
                }

                $tersediaBaru = (int) $saldo->tersedia - $jumlah;
                $ditahanBaru = (int) $saldo->ditahan + $jumlah;

                DB::table('saldo_nasabah')
                    ->where('user_id', $userId)
                    ->update([
                        'tersedia' => $tersediaBaru,
                        'ditahan' => $ditahanBaru,
                        'updated_at' => now(),
                    ]);

                $user = User::find($userId);
                $metode = (string) $data['metode_bayar'];
                $jenisTujuan = str_contains(strtolower($metode), 'bank') ? 'bank' : 'ewallet';

                $tukar = TukarSaldo::create([
                    'kode' => 'TS-' . Str::upper(Str::random(10)),
                    'nasabah_id' => $userId,
                    'nominal' => $jumlah,
                    'jenis_tujuan' => $jenisTujuan,
                    'nama_tujuan' => $metode,
                    'nomor_tujuan' => (string) $data['no_rekening'],
                    'nama_pemilik' => $data['nama_pemilik'] ?? ($user?->nama ?? 'Nasabah'),
                    'status' => 'MENUNGGU',
                ]);

                if (Schema::hasTable('mutasi_saldo')) {
                    DB::table('mutasi_saldo')->insert([
                        'user_id' => $userId,
                        'tipe' => 'TUKAR_SALDO_TAHAN',
                        'jumlah' => -$jumlah,
                        'tersedia_setelah' => $tersediaBaru,
                        'ditahan_setelah' => $ditahanBaru,
                        'referensi_tipe' => 'tukar_saldo',
                        'referensi_id' => $tukar->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $this->createNotif(
                    userId: $userId,
                    judul: 'Tukar Saldo Diajukan',
                    isi: 'Permintaan tukar saldo Rp' . number_format($jumlah, 0, ',', '.') . ' sedang menunggu persetujuan admin.',
                    data: ['tukar_saldo_id' => $tukar->id]
                );

                return $tukar;
            });
        }

        // Fallback legacy Proyek 2
        return DB::transaction(function () use ($userId, $data) {
            $saldo = Saldo::where('id_pengguna', $userId)->lockForUpdate()->firstOrFail();

            $hasActiveRequest = PenarikanSaldo::where('id_pengguna', $userId)
                ->whereIn('status', ['pending', 'diproses'])
                ->exists();

            if ($hasActiveRequest) {
                throw ValidationException::withMessages([
                    'penarikan' => 'Masih ada permintaan tukar saldo yang sedang diproses.',
                ]);
            }

            $jumlah = (int) $data['jumlah_tarik'];

            if ((float) $saldo->jumlah_saldo < $jumlah) {
                throw ValidationException::withMessages([
                    'jumlah_tarik' => 'Saldo tersedia tidak mencukupi.',
                ]);
            }

            $saldo->decrement('jumlah_saldo', $jumlah);
            $saldo->increment('jumlah_saldo_ditahan', $jumlah);
            $saldo->update(['tgl_update' => now()]);

            $penarikan = PenarikanSaldo::create([
                'id_pengguna' => $userId,
                'id_saldo' => $saldo->id,
                'jumlah_tarik' => $jumlah,
                'metode_bayar' => $data['metode_bayar'],
                'no_rekening' => $data['no_rekening'],
                'status' => 'pending',
                'tgl_penarikan' => now(),
            ]);

            Notifikasi::create([
                'id_pengguna' => $userId,
                'judul' => 'Penarikan Diajukan',
                'pesan' => 'Permintaan penarikan Rp ' . number_format($jumlah, 0, ',', '.') . ' sedang diproses.',
                'tipe' => 'saldo',
                'status_notifikasi' => 'belum_dibaca',
            ]);

            return $penarikan;
        });
    }

    public function setujui(int $penarikanId): TukarSaldo|PenarikanSaldo
    {
        if (Schema::hasTable('saldo_nasabah') && Schema::hasTable('tukar_saldo')) {
            return DB::transaction(function () use ($penarikanId) {
                $tukar = TukarSaldo::lockForUpdate()->findOrFail($penarikanId);

                if (! in_array($tukar->status, ['MENUNGGU', 'DIPROSES'], true)) {
                    throw ValidationException::withMessages([
                        'penarikan' => 'Permintaan ini sudah diproses sebelumnya.',
                    ]);
                }

                $saldo = DB::table('saldo_nasabah')
                    ->where('user_id', $tukar->nasabah_id)
                    ->lockForUpdate()
                    ->first();

                $jumlah = (int) $tukar->nominal;
                if (! $saldo || (int) $saldo->ditahan < $jumlah) {
                    throw ValidationException::withMessages([
                        'penarikan' => 'Saldo ditahan tidak mencukupi untuk menyelesaikan permintaan ini.',
                    ]);
                }

                $ditahanBaru = (int) $saldo->ditahan - $jumlah;

                DB::table('saldo_nasabah')
                    ->where('user_id', $tukar->nasabah_id)
                    ->update([
                        'ditahan' => $ditahanBaru,
                        'updated_at' => now(),
                    ]);

                $tukar->update([
                    'status' => 'BERHASIL',
                    'diproses_oleh' => Auth::id(),
                    'diproses_at' => now(),
                ]);

                if (Schema::hasTable('mutasi_saldo')) {
                    DB::table('mutasi_saldo')->insert([
                        'user_id' => $tukar->nasabah_id,
                        'tipe' => 'TUKAR_SALDO_SELESAI',
                        'jumlah' => 0,
                        'tersedia_setelah' => (int) $saldo->tersedia,
                        'ditahan_setelah' => $ditahanBaru,
                        'referensi_tipe' => 'tukar_saldo',
                        'referensi_id' => $tukar->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $this->createNotif(
                    userId: $tukar->nasabah_id,
                    judul: 'Tukar Saldo Disetujui',
                    isi: 'Dana sebesar Rp' . number_format($jumlah, 0, ',', '.') . ' telah disetujui.',
                    data: ['tukar_saldo_id' => $tukar->id]
                );

                AdminSyncService::logActivity(
                    adminId: Auth::id(),
                    jenis: 'update',
                    deskripsi: "Menyetujui tukar saldo {$tukar->kode} sebesar Rp" . number_format($jumlah, 0, ',', '.'),
                    modul: 'tukar_saldo',
                    dataId: $tukar->id
                );

                return $tukar;
            });
        }

        return DB::transaction(function () use ($penarikanId) {
            $penarikan = PenarikanSaldo::lockForUpdate()->findOrFail($penarikanId);

            if ($penarikan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'penarikan' => 'Permintaan ini sudah diproses sebelumnya.',
                ]);
            }

            $saldo = Saldo::whereKey($penarikan->id_saldo)->lockForUpdate()->firstOrFail();
            $jumlah = (int) $penarikan->jumlah_tarik;

            if ((float) $saldo->jumlah_saldo_ditahan < $jumlah) {
                throw ValidationException::withMessages([
                    'penarikan' => 'Saldo ditahan tidak mencukupi untuk menyelesaikan permintaan ini.',
                ]);
            }

            $saldo->decrement('jumlah_saldo_ditahan', $jumlah);
            $saldo->update(['tgl_update' => now()]);
            $penarikan->update(['status' => 'disetujui']);

            Notifikasi::create([
                'id_pengguna' => $penarikan->id_pengguna,
                'judul' => 'Penarikan Disetujui',
                'pesan' => 'Dana sebesar Rp ' . number_format($jumlah, 0, ',', '.') . ' telah disetujui.',
                'tipe' => 'saldo',
                'status_notifikasi' => 'belum_dibaca',
            ]);

            return $penarikan;
        });
    }

    public function tolak(int $penarikanId, string $alasan): TukarSaldo|PenarikanSaldo
    {
        if (Schema::hasTable('saldo_nasabah') && Schema::hasTable('tukar_saldo')) {
            return DB::transaction(function () use ($penarikanId, $alasan) {
                $tukar = TukarSaldo::lockForUpdate()->findOrFail($penarikanId);

                if (! in_array($tukar->status, ['MENUNGGU', 'DIPROSES'], true)) {
                    throw ValidationException::withMessages([
                        'penarikan' => 'Permintaan ini sudah diproses sebelumnya.',
                    ]);
                }

                $saldo = DB::table('saldo_nasabah')
                    ->where('user_id', $tukar->nasabah_id)
                    ->lockForUpdate()
                    ->first();

                $jumlah = (int) $tukar->nominal;
                if (! $saldo || (int) $saldo->ditahan < $jumlah) {
                    throw ValidationException::withMessages([
                        'penarikan' => 'Saldo ditahan tidak mencukupi untuk menyelesaikan permintaan ini.',
                    ]);
                }

                $tersediaBaru = (int) $saldo->tersedia + $jumlah;
                $ditahanBaru = (int) $saldo->ditahan - $jumlah;

                DB::table('saldo_nasabah')
                    ->where('user_id', $tukar->nasabah_id)
                    ->update([
                        'tersedia' => $tersediaBaru,
                        'ditahan' => $ditahanBaru,
                        'updated_at' => now(),
                    ]);

                $tukar->update([
                    'status' => 'DITOLAK',
                    'alasan_penolakan' => $alasan,
                    'diproses_oleh' => Auth::id(),
                    'diproses_at' => now(),
                ]);

                if (Schema::hasTable('mutasi_saldo')) {
                    DB::table('mutasi_saldo')->insert([
                        'user_id' => $tukar->nasabah_id,
                        'tipe' => 'TUKAR_SALDO_KEMBALI',
                        'jumlah' => $jumlah,
                        'tersedia_setelah' => $tersediaBaru,
                        'ditahan_setelah' => $ditahanBaru,
                        'referensi_tipe' => 'tukar_saldo',
                        'referensi_id' => $tukar->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $this->createNotif(
                    userId: $tukar->nasabah_id,
                    judul: 'Tukar Saldo Ditolak',
                    isi: 'Tukar saldo Rp' . number_format($jumlah, 0, ',', '.') . ' ditolak. Alasan: ' . $alasan,
                    data: ['tukar_saldo_id' => $tukar->id]
                );

                AdminSyncService::logActivity(
                    adminId: Auth::id(),
                    jenis: 'update',
                    deskripsi: "Menolak tukar saldo {$tukar->kode}: {$alasan}",
                    modul: 'tukar_saldo',
                    dataId: $tukar->id
                );

                return $tukar;
            });
        }

        return DB::transaction(function () use ($penarikanId, $alasan) {
            $penarikan = PenarikanSaldo::lockForUpdate()->findOrFail($penarikanId);

            if ($penarikan->status !== 'pending') {
                throw ValidationException::withMessages([
                    'penarikan' => 'Permintaan ini sudah diproses sebelumnya.',
                ]);
            }

            $saldo = Saldo::whereKey($penarikan->id_saldo)->lockForUpdate()->firstOrFail();
            $jumlah = (int) $penarikan->jumlah_tarik;

            if ((float) $saldo->jumlah_saldo_ditahan < $jumlah) {
                throw ValidationException::withMessages([
                    'penarikan' => 'Saldo ditahan tidak mencukupi untuk menyelesaikan permintaan ini.',
                ]);
            }

            $saldo->increment('jumlah_saldo', $jumlah);
            $saldo->decrement('jumlah_saldo_ditahan', $jumlah);
            $saldo->update(['tgl_update' => now()]);
            $penarikan->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $alasan,
            ]);

            Notifikasi::create([
                'id_pengguna' => $penarikan->id_pengguna,
                'judul' => 'Penarikan Ditolak',
                'pesan' => 'Penarikan Rp ' . number_format($jumlah, 0, ',', '.') . ' ditolak. Alasan: ' . $alasan,
                'tipe' => 'saldo',
                'status_notifikasi' => 'belum_dibaca',
            ]);

            return $penarikan;
        });
    }

    private function createNotif(int $userId, string $judul, string $isi, array $data = []): void
    {
        if (! Schema::hasTable('notifikasi')) {
            return;
        }

        $row = [
            'tipe' => 'tukar_saldo',
            'judul' => $judul,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('notifikasi', 'user_id')) {
            $row['user_id'] = $userId;
        }
        if (Schema::hasColumn('notifikasi', 'isi')) {
            $row['isi'] = $isi;
        }
        if (Schema::hasColumn('notifikasi', 'data')) {
            $row['data'] = json_encode($data, JSON_UNESCAPED_UNICODE);
        }
        if (Schema::hasColumn('notifikasi', 'id_pengguna')) {
            $row['id_pengguna'] = $userId;
        }
        if (Schema::hasColumn('notifikasi', 'pesan')) {
            $row['pesan'] = $isi;
        }
        if (Schema::hasColumn('notifikasi', 'status_notifikasi')) {
            $row['status_notifikasi'] = 'belum_dibaca';
        }

        DB::table('notifikasi')->insert($row);
    }
}
