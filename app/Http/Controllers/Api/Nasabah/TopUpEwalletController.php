<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Services\TopUpEwalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TopUpEwalletController extends Controller
{
    public function __construct(
        private readonly TopUpEwalletService $topUpEwalletService
    ) {
    }

    /**
     * Membuat transaksi top-up e-wallet.
     *
     * POST /api/nasabah/saldo/top-up-ewallet
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'metode_bayar' => [
                'required',
                'string',
                'max:50',
                'in:DANA,OVO,GoPay,ShopeePay',
            ],
            'nama_penerima' => [
                'required',
                'string',
                'max:150',
            ],
            'nomor_penerima' => [
                'required',
                'string',
                'max:50',
            ],
            'jumlah' => [
                'required',
                'integer',
                'min:10000',
            ],
        ]);

        $topUp = $this->topUpEwalletService->proses(
            userId: (int) $request->user()->id,
            metodeBayar: $validated['metode_bayar'],
            namaPenerima: $validated['nama_penerima'],
            nomorPenerima: $validated['nomor_penerima'],
            jumlah: (int) $validated['jumlah'],
        );

        return response()->json([
            'status' => true,
            'message' => 'Top-up E-wallet berhasil diproses.',
            'data' => [
                'id' => $topUp->id,
                'type' => 'top_up_ewallet',
                'metode_bayar' => $topUp->metode_bayar,
                'nama_penerima' => $topUp->nama_penerima,
                'nomor_penerima' => $topUp->nomor_penerima,
                'jumlah' => $topUp->jumlah,
                'status' => $topUp->status,
                'referensi' => $topUp->referensi,
                'created_at' => $topUp->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}