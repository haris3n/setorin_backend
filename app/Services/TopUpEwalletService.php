<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Saldo;
use App\Models\TopUpEwallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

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
            $saldo = Saldo::where('id_pengguna', $userId)
                ->lockForUpdate()
                ->first();

            if (!$saldo) {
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