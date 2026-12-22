<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\PenarikanSaldo;
use App\Models\Setoran;
use App\Models\TopUpEwallet;
use App\Models\TransaksiPenyetoran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RiwayatTransaksiController extends Controller
{
    /**
     * Mengambil satu daftar riwayat transaksi milik nasabah.
     *
     * Sumber data:
     * - Setoran Proyek 3 (`setoran` & `setoran_detail`) + fallback legacy
     * - Tukar saldo (`tukar_saldo`) + fallback `penarikan_saldo`
     * - Top-up E-wallet (`top_up_ewallet`)
     *
     * GET /api/nasabah/riwayat-transaksi
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $nasabah = $request->user()->nasabah;

        $limit = (int) $request->input('limit', 50);
        $limit = max(1, min($limit, 100));

        $items = collect();

        // 1. Setoran Proyek 3 (sumber utama dari Portal Petugas rh-banksampah)
        if (Schema::hasTable('setoran')) {
            $setoranP3 = Setoran::where('nasabah_id', $userId)
                ->with('detail')
                ->orderByDesc('created_at')
                ->take($limit)
                ->get();

            foreach ($setoranP3 as $trx) {
                $eventDate = $trx->diverifikasi_at ?? $trx->created_at;
                $totalNilai = (int) ($trx->total_nilai ?? 0);
                $totalKg = (float) ($trx->total_kg ?? 0);
                $totalLiter = (float) ($trx->total_liter ?? 0);

                $beratParts = [];
                if ($totalKg > 0 || $totalLiter <= 0) {
                    $beratParts[] = number_format($totalKg, 2, ',', '.') . ' kg';
                }
                if ($totalLiter > 0) {
                    $beratParts[] = number_format($totalLiter, 2, ',', '.') . ' liter';
                }

                $details = $trx->detail->map(function ($d) {
                    return [
                        'material' => $d->nama_jenis,
                        'weight' => (float) $d->jumlah,
                        'unit' => $d->satuan ?? 'kg',
                        'price_per_kg' => (int) $d->harga_beli_snapshot,
                        'subtotal' => (int) $d->subtotal,
                    ];
                })->values();

                $items->push([
                    'id' => 'setoran-p3-' . $trx->id,
                    'type' => 'setoran',
                    'kode' => $trx->kode,
                    'title' => 'Setoran sampah ' . $trx->kode,
                    'subtitle' => implode(' + ', $beratParts) . ' • Rp' . $this->formatNumber($totalNilai),
                    'total_berat_kg' => $totalKg,
                    'total_liter' => $totalLiter,
                    'amount' => $totalNilai,
                    'status' => $trx->status,
                    'alasan_batal' => $trx->alasan_batal,
                    'reference_id' => $trx->id,
                    'bank_name' => 'Bank Sampah Rumah Hijau',
                    'details' => $details,
                    'created_at' => $this->toIsoDate($eventDate),
                ]);
            }
        }

        // 2. Fallback setoran legacy (Proyek 2) jika masih ada data lama
        if ($nasabah && Schema::hasTable('transaksi_penyetoran')) {
            $setoran = TransaksiPenyetoran::where('id_nasabah', $nasabah->id)
                ->with(['detail.hargaSampah', 'bankSampah'])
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
                    'total_berat_kg' => (float) $weight,
                    'amount' => $coins,
                    'status' => $status,
                    'reference_id' => $transaction->id,
                    'bank_name' => $transaction->bankSampah?->nama_bank ?? 'Bank Sampah Rumah Hijau',
                    'details' => $details,
                    'created_at' => $this->toIsoDate($eventDate),
                ]);
            }
        }

        // 3. Riwayat Tukar Saldo (Proyek 3)
        if (Schema::hasTable('tukar_saldo')) {
            $tukarSaldo = DB::table('tukar_saldo')
                ->where('nasabah_id', $userId)
                ->orderByDesc('created_at')
                ->take($limit)
                ->get();

            foreach ($tukarSaldo as $row) {
                $amount = (float) ($row->nominal ?? 0);
                $tujuan = $row->nama_tujuan ?? $row->jenis_tujuan ?? 'Rekening/E-wallet';

                $items->push([
                    'id' => 'tukar-saldo-' . $row->id,
                    'type' => 'penarikan',
                    'kode' => $row->kode ?? null,
                    'title' => 'Tukar saldo',
                    'subtitle' => "Rp{$this->formatNumber($amount)} • {$tujuan}",
                    'amount' => $amount,
                    'status' => $row->status,
                    'alasan_penolakan' => $row->alasan_penolakan ?? null,
                    'reference_id' => $row->id,
                    'bank_name' => $tujuan,
                    'details' => [],
                    'created_at' => $this->toIsoDate($row->diproses_at ?? $row->created_at),
                ]);
            }
        }

        // 4. Penarikan saldo legacy
        if (Schema::hasTable('penarikan_saldo')) {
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
        }

        // 5. Top-up E-wallet
        if (Schema::hasTable('top_up_ewallet')) {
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
        }

        $items = $items
            ->sortByDesc(fn (array $item) => $item['created_at'] ?? '')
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
        if (! $value) {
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
