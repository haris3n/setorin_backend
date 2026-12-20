<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\PenarikanSaldo;
use App\Models\TransaksiPenyetoran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AktivitasController extends Controller
{
    /**
     * Mengambil aktivitas nyata milik nasabah.
     *
     * Sumber aktivitas:
     * - Setoran/transaksi penyetoran
     * - Penarikan saldo
     * - Notifikasi yang berkaitan dengan akun nasabah
     *
     * GET /api/nasabah/aktivitas
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $nasabah = $request->user()->nasabah;

        if (!$nasabah) {
            return response()->json([
                'status' => false,
                'message' => 'Data nasabah tidak tersedia.',
            ], 404);
        }

        $limit = (int) $request->input('limit', 20);
        $limit = max(1, min($limit, 50));

        $activities = collect();

        /*
         * 1. Aktivitas setoran/transaksi
         */
        $transactions = TransaksiPenyetoran::where('id_nasabah', $nasabah->id)
            ->orderByDesc('created_at')
            ->take($limit)
            ->get([
                'id',
                'tgl_setor',
                'total_berat_kg',
                'total_koin',
                'status',
                'created_at',
            ]);

        foreach ($transactions as $transaction) {
            $status = strtolower((string) ($transaction->status ?? ''));

            if (in_array($status, ['selesai', 'sukses', 'berhasil'], true)) {
                $title = 'Setoran berhasil diverifikasi';
            } elseif (in_array($status, ['proses', 'diproses', 'pending'], true)) {
                $title = 'Setoran sedang diproses';
            } elseif (in_array($status, ['batal', 'ditolak', 'gagal'], true)) {
                $title = 'Setoran tidak berhasil';
            } else {
                $title = 'Status setoran diperbarui';
            }

            $weight = $transaction->total_berat_kg ?? 0;
            $coins = $transaction->total_koin ?? 0;

            $eventDate = $transaction->tgl_setor ?? $transaction->created_at;

            $activities->push([
                'id' => 'setoran-' . $transaction->id,
                'source' => 'setoran',
                'type' => 'setoran',
                'title' => $title,
                'subtitle' => "{$weight} kg • {$coins} koin",
                'status' => $transaction->status,
                'reference_id' => $transaction->id,
                'created_at' => $this->toIsoDate($eventDate),
            ]);
        }

        /*
         * 2. Aktivitas penarikan saldo
         */
        $withdrawals = PenarikanSaldo::where('id_pengguna', $userId)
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

        foreach ($withdrawals as $withdrawal) {
            $status = strtolower((string) ($withdrawal->status ?? ''));

            if (in_array($status, ['selesai', 'berhasil', 'sukses'], true)) {
                $title = 'Penarikan saldo berhasil';
            } elseif (in_array($status, ['ditolak', 'batal', 'gagal'], true)) {
                $title = 'Penarikan saldo ditolak';
            } else {
                $title = 'Penarikan saldo sedang diproses';
            }

            $amount = number_format(
                (float) ($withdrawal->jumlah_tarik ?? 0),
                0,
                ',',
                '.'
            );

            $method = $withdrawal->metode_bayar ?? 'Metode pembayaran belum tersedia';
            $eventDate = $withdrawal->tgl_penarikan ?? $withdrawal->created_at;

            $activities->push([
                'id' => 'penarikan-' . $withdrawal->id,
                'source' => 'penarikan',
                'type' => 'penarikan',
                'title' => $title,
                'subtitle' => "Rp{$amount} • {$method}",
                'status' => $withdrawal->status,
                'reference_id' => $withdrawal->id,
                'created_at' => $this->toIsoDate($eventDate),
            ]);
        }

        /*
         * 3. Aktivitas dari notifikasi akun.
         *
         * Ini bukan log navigasi.
         * Notifikasi hanya dimasukkan sebagai aktivitas jika memang
         * sudah tercatat oleh backend untuk user tersebut.
         */
        $notifications = Notifikasi::where('id_pengguna', $userId)
            ->orderByDesc('created_at')
            ->take($limit)
            ->get([
                'id',
                'judul',
                'pesan',
                'tipe',
                'status_notifikasi',
                'created_at',
            ]);

        foreach ($notifications as $notification) {
            $activities->push([
                'id' => 'notifikasi-' . $notification->id,
                'source' => 'notifikasi',
                'type' => $notification->tipe ?? 'informasi',
                'title' => $notification->judul ?? 'Informasi akun',
                'subtitle' => $notification->pesan ?? '',
                'status' => $notification->status_notifikasi,
                'reference_id' => $notification->id,
                'created_at' => $this->toIsoDate($notification->created_at),
            ]);
        }

        /*
         * Gabungkan semua sumber aktivitas lalu urutkan dari yang terbaru.
         */
        $activities = $activities
            ->sortByDesc(function (array $activity) {
                return $activity['created_at'] ?? '';
            })
            ->values()
            ->take($limit)
            ->values();

        return response()->json([
            'status' => true,
            'data' => $activities,
        ]);
    }

    /**
     * Mengubah tanggal menjadi format ISO yang aman dikirim ke mobile.
     */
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
}