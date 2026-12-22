<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Saldo;
use App\Models\TopUpEwallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TopUpEwalletService
{
    /**
     * Membuat transaksi top-up e-wallet dan mengurangi saldo nasabah.
     *
     * Top-up di aplikasi ini diperlakukan sebagai transfer internal
     * dari saldo Setor.in ke e-wallet tujuan.
     */
    public function proses(
        int $userId,
        string $metodeBayar,
        string $namaPenerima,
        string $nomorPenerima,
        int $jumlah
    ): TopUpEwallet {
        return DB::transaction(function () use (
            $userId,
            $metodeBayar,
            $namaPenerima,
            $nomorPenerima,
            $jumlah
        ) {
            if (Schema::hasTable('saldo_nasabah')) {
                $saldoP3 = DB::table('saldo_nasabah')
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if (! $saldoP3) {
                    throw ValidationException::withMessages([
                        'saldo' => 'Data saldo pengguna tidak ditemukan.',
                    ]);
                }

                if ((int) $saldoP3->tersedia < $jumlah) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Saldo tersedia tidak mencukupi.',
                    ]);
                }

                $tersediaBaru = (int) $saldoP3->tersedia - $jumlah;

                DB::table('saldo_nasabah')
                    ->where('user_id', $userId)
                    ->update([
                        'tersedia' => $tersediaBaru,
                        'updated_at' => now(),
                    ]);

                $topUp = TopUpEwallet::create([
                    'id_pengguna' => $userId,
                    'metode_bayar' => $metodeBayar,
                    'nama_penerima' => $namaPenerima,
                    'nomor_penerima' => $nomorPenerima,
                    'jumlah' => $jumlah,
                    'status' => 'berhasil',
                    'referensi' => 'TOPUP-' . strtoupper(Str::random(12)),
                ]);

                if (Schema::hasTable('mutasi_saldo')) {
                    DB::table('mutasi_saldo')->insert([
                        'user_id' => $userId,
                        'tipe' => 'TOP_UP_EWALLET',
                        'jumlah' => -$jumlah,
                        'tersedia_setelah' => $tersediaBaru,
                        'ditahan_setelah' => (int) $saldoP3->ditahan,
                        'referensi_tipe' => 'top_up_ewallet',
                        'referensi_id' => $topUp->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $notifRow = [
                    'tipe' => 'top_up_ewallet',
                    'judul' => 'Top-up E-wallet berhasil',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $pesan = 'Top-up sebesar Rp' . number_format($jumlah, 0, ',', '.') . ' ke ' . $metodeBayar . ' berhasil.';

                if (Schema::hasColumn('notifikasi', 'user_id')) {
                    $notifRow['user_id'] = $userId;
                }
                if (Schema::hasColumn('notifikasi', 'isi')) {
                    $notifRow['isi'] = $pesan;
                }
                if (Schema::hasColumn('notifikasi', 'id_pengguna')) {
                    $notifRow['id_pengguna'] = $userId;
                }
                if (Schema::hasColumn('notifikasi', 'pesan')) {
                    $notifRow['pesan'] = $pesan;
                }
                if (Schema::hasColumn('notifikasi', 'status_notifikasi')) {
                    $notifRow['status_notifikasi'] = 'belum_dibaca';
                }
                DB::table('notifikasi')->insert($notifRow);

                return $topUp;
            }

            // Fallback legacy Proyek 2
            $saldo = Saldo::where('id_pengguna', $userId)
                ->lockForUpdate()
                ->first();

            if (! $saldo) {
                throw ValidationException::withMessages([
                    'saldo' => 'Data saldo pengguna tidak ditemukan.',
                ]);
            }

            if ((float) $saldo->jumlah_saldo < $jumlah) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Saldo tersedia tidak mencukupi.',
                ]);
            }

            $saldo->decrement('jumlah_saldo', $jumlah);
            $saldo->update([
                'tgl_update' => now(),
            ]);

            $topUp = TopUpEwallet::create([
                'id_pengguna' => $userId,
                'metode_bayar' => $metodeBayar,
                'nama_penerima' => $namaPenerima,
                'nomor_penerima' => $nomorPenerima,
                'jumlah' => $jumlah,
                'status' => 'berhasil',
                'referensi' => 'TOPUP-' . strtoupper(Str::random(12)),
            ]);

            Notifikasi::create([
                'id_pengguna' => $userId,
                'judul' => 'Top-up E-wallet berhasil',
                'pesan' => 'Top-up sebesar Rp ' .
                    number_format($jumlah, 0, ',', '.') .
                    ' ke ' . $metodeBayar . ' berhasil.',
                'tipe' => 'top_up_ewallet',
                'status_notifikasi' => 'belum_dibaca',
            ]);

            return $topUp;
        });
    }
}
