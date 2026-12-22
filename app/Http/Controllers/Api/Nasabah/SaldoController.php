<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\{Saldo, Koin, PenarikanSaldo};
use App\Services\PenarikanSaldoService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaldoController extends Controller
{
    /**
     * Menampilkan informasi saldo, total koin, dan riwayat penarikan terbaru.
     * GET /api/nasabah/saldo
     */
    public function show(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $tersedia = 0;
        $ditahan = 0;

        if (Schema::hasTable('saldo_nasabah')) {
            $saldoRow = DB::table('saldo_nasabah')
                ->where('user_id', $userId)
                ->first();

            $tersedia = (int) ($saldoRow->tersedia ?? 0);
            $ditahan = (int) ($saldoRow->ditahan ?? 0);
        }

        // Hitung total koin (kompatibilitas data lama jika tabel tersedia)
        $totalKoin = Schema::hasTable('koin')
            ? (int) Koin::where('id_pengguna', $userId)->sum('jumlah_koin')
            : 0;

        // Ambil 5 riwayat penarikan / tukar saldo terakhir
        if (Schema::hasTable('tukar_saldo')) {
            $riwayatPenarikan = DB::table('tukar_saldo')
                ->where('nasabah_id', $userId)
                ->orderByDesc('created_at')
                ->take(5)
                ->get();
        } elseif (Schema::hasTable('penarikan_saldo')) {
            $riwayatPenarikan = PenarikanSaldo::where('id_pengguna', $userId)
                ->orderByDesc('created_at')
                ->take(5)
                ->get();
        } else {
            $riwayatPenarikan = [];
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'saldo' => [
                    'tersedia' => $tersedia,
                    'ditahan'  => $ditahan,
                ],
                'saldo_tersedia'    => $tersedia,
                'saldo_ditahan'     => $ditahan,
                'saldo_tertahan'    => $ditahan,
                'has_pin'           => filled($request->user()->pin_hash),
                'total_koin'        => $totalKoin,
                'riwayat_penarikan' => $riwayatPenarikan,
            ],
        ]);
    }

    /**
     * Menukarkan koin menjadi saldo (1 koin = Rp 10).
     * POST /api/nasabah/tukar-koin
     */
    public function tukarKoin(Request $request): JsonResponse
    {
        $request->validate([
            'jumlah_koin' => 'required|integer|min:1'
        ]);

        $userId = $request->user()->id;
        $totalKoin = Koin::where('id_pengguna', $userId)->sum('jumlah_koin');

        if ($totalKoin < $request->jumlah_koin) {
            return response()->json([
                'status'  => false,
                'message' => 'Koin tidak mencukupi untuk penukaran ini.'
            ], 422);
        }

        $nilaiSaldo = $request->jumlah_koin * 10; // Konfigurasi: 1 koin = Rp 10

        return DB::transaction(function () use ($request, $userId, $nilaiSaldo) {
            // 1. Kurangi koin (catat sebagai transaksi keluar/negatif)
            Koin::create([
                'id_pengguna' => $userId,
                'jumlah_koin' => -$request->jumlah_koin,
                'sumber'      => 'tukar_saldo' // Label sumber lebih spesifik
            ]);

            // 2. Tambah saldo
            $saldo = Saldo::where('id_pengguna', $userId)->first();
            $saldo->increment('jumlah_saldo', $nilaiSaldo);
            $saldo->update(['tgl_update' => now()]);

            return response()->json([
                'status'  => true,
                'message' => "Berhasil menukar {$request->jumlah_koin} koin menjadi Rp " . number_format($nilaiSaldo, 0, ',', '.')
            ]);
        });
    }

    /**
     * Mengajukan permintaan penarikan saldo ke rekening/e-wallet.
     * POST /api/nasabah/tarik-saldo
     */
    public function ajukanPenarikan(Request $request): JsonResponse
    {
        $request->validate([
            'jumlah_tarik' => 'required|integer|min:10000',
            'metode_bayar' => 'required|string', // Contoh: Dana, OVO, Transfer Bank
            'no_rekening'  => 'required|string',
        ]);

        $userId = $request->user()->id;
        app(PenarikanSaldoService::class)->ajukan($userId, $request->only([
            'jumlah_tarik',
            'metode_bayar',
            'no_rekening',
        ]));

        return response()->json([
            'status'  => true,
            'message' => 'Permintaan penarikan berhasil diajukan. Mohon tunggu verifikasi admin.'
        ]);
    }
}