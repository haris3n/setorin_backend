<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\PenarikanSaldo;
use App\Models\Saldo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenarikanSaldoService
{
    public function ajukan(int $userId, array $data): PenarikanSaldo
    {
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

    public function setujui(int $penarikanId): PenarikanSaldo
    {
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

    public function tolak(int $penarikanId, string $alasan): PenarikanSaldo
    {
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
}
