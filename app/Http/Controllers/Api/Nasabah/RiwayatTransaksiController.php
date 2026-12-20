<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\PenarikanSaldo;
use App\Models\TransaksiPenyetoran;
use App\Models\TopUpEwallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RiwayatTransaksiController extends Controller
{
    /**
     * Mengambil satu daftar riwayat transaksi milik nasabah.
     *
     * Sumber data:
     * - Transaksi penyetoran
     * - Penarikan saldo
     *
     * GET /api/nasabah/riwayat-transaksi
     */
    public function index(Request $request): JsonResponse
    {
        $nasabah = $request->user()->nasabah;
        $userId = $request->user()->id;

        if (!$nasabah) {
            return response()->json([
                'status' => false,
                'message' => 'Data nasabah tidak tersedia.',
            ], 404);
        }

        $limit = (int) $request->input('limit', 50);
        $limit = max(1, min($limit, 100));

        $items = collect();

        $setoran = TransaksiPenyetoran::where('id_nasabah', $nasabah->id)
            ->with([
                'detail.hargaSampah',
                'bankSampah',
            ])
            ->orderByDesc('created_at')
            ->take($limit)
            ->get();

        foreach ($setoran as $transaction) {
            $eventDate = $transaction->tgl_setor ?? $transaction->created_at;
            $status = (string) ($transaction->status ?? 'selesai');
            $weight = $transaction->total_berat_kg ?? 0;
            $coins = $transaction->total_koin ?? 0;

            $details = $transaction->detail->map(function ($detail) {
                return [
                    'material' => $detail->hargaSampah?->jenis_sampah,
                    'weight' => $detail->berat_kg,
                    'price_per_kg' => $detail->hargaSampah?->harga_per_kg,
                    'subtotal' => $detail->subtotal,
                ];
            })->values();

            $items->push([
                'id' => 'setoran-' . $transaction->id,
                'type' => 'setoran',
                'title' => 'Setoran sampah',
                'subtitle' => "{$weight} kg • {$coins} koin",
                'amount' => $coins,
                'status' => $status,
                'reference_id' => $transaction->id,
                'bank_name' => $transaction->bankSampah?->nama_bank_sampah,
                'details' => $details,
                'created_at' => $this->toIsoDate($eventDate),
            ]);
        }

        $penarikan = PenarikanSaldo::where('id_pengguna', $userId)
            ->orderByDesc('created_at')
            ->take($limit)
            ->get([
                'id',
                'jumlah_tarik',
                'metode_bayar',
                'status',
                'tgl_penarikan',
                'created_at',
            ]);

        foreach ($penarikan as $withdrawal) {
            $eventDate = $withdrawal->tgl_penarikan ?? $withdrawal->created_at;
            $amount = (float) ($withdrawal->jumlah_tarik ?? 0);
            $method = $withdrawal->metode_bayar ?? 'Metode pembayaran belum tersedia';

            $items->push([
                'id' => 'penarikan-' . $withdrawal->id,
                'type' => 'penarikan',
                'title' => 'Penarikan saldo',
                'subtitle' => "Rp{$this->formatNumber($amount)} • {$method}",
                'amount' => $amount,
                'status' => $withdrawal->status,
                'reference_id' => $withdrawal->id,
                'bank_name' => null,
                'details' => [],
                'created_at' => $this->toIsoDate($eventDate),
            ]);
        }

        $topUps = TopUpEwallet::where('id_pengguna', $userId)
            ->orderByDesc('created_at')
            ->take($limit)
            ->get([
                'id',
                'metode_bayar',
                'nama_penerima',
                'nomor_penerima',
                'jumlah',
                'status',
                'referensi',
                'created_at',
            ]);

        foreach ($topUps as $topUp) {
            $amount = (float) ($topUp->jumlah ?? 0);

            $items->push([
                'id' => 'top-up-' . $topUp->id,
                'type' => 'top_up_ewallet',
                'title' => 'Top-up E-wallet',
                'subtitle' => "Rp{$this->formatNumber($amount)} • {$topUp->metode_bayar}",
                'amount' => $amount,
                'status' => $topUp->status,
                'reference_id' => $topUp->referensi,
                'bank_name' => $topUp->metode_bayar,
                'details' => [],
                'created_at' => $this->toIsoDate($topUp->created_at),
            ]);
        }

        $items = $items
            ->sortByDesc(function (array $item) {
                return $item['created_at'] ?? '';
            })
            ->values()
            ->take($limit)
            ->values();

        return response()->json([
            'status' => true,
            'data' => $items,
        ]);
    }

    private function toIsoDate($value): ?string
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::parse($value)->toIso8601String();
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function formatNumber(float $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
