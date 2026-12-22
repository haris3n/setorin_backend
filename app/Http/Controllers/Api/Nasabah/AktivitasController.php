<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\PenarikanSaldo;
use App\Models\Setoran;
use App\Models\TransaksiPenyetoran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AktivitasController extends Controller
{
    /**
     * Mengambil aktivitas nyata milik nasabah (Proyek 3 & fallback legacy).
     *
     * GET /api/nasabah/aktivitas
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $nasabah = $request->user()->nasabah;

        $limit = (int) $request->input('limit', 20);
        $limit = max(1, min($limit, 50));

        $activities = collect();

        /*
         * 1. Aktivitas setoran Proyek 3 (dari Portal Petugas rh-banksampah)
         */
        if (Schema::hasTable('setoran')) {
            $setoranP3 = Setoran::where('nasabah_id', $userId)
                ->orderByDesc('created_at')
                ->take($limit)
                ->get();

            foreach ($setoranP3 as $trx) {
                $status = strtoupper((string) ($trx->status ?? ''));

                $title = match ($status) {
                    'SELESAI' => 'Setoran selesai diverifikasi',
                    'MENUNGGU_VERIFIKASI' => 'Setoran menunggu verifikasi',
                    'DIBATALKAN' => 'Setoran dibatalkan',
                    default => 'Status setoran diperbarui',
                };

                $kg = number_format((float) ($trx->total_kg ?? 0), 2, ',', '.');
                $nilai = number_format((int) ($trx->total_nilai ?? 0), 0, ',', '.');
                $eventDate = $trx->diverifikasi_at ?? $trx->dibatalkan_at ?? $trx->created_at;

                $activities->push([
                    'id' => 'setoran-p3-' . $trx->id,
                    'source' => 'setoran',
                    'type' => 'setoran',
                    'title' => $title . ' (' . $trx->kode . ')',
                    'subtitle' => "{$kg} kg • Rp{$nilai}",
                    'status' => $trx->status,
                    'reference_id' => $trx->id,
                    'created_at' => $this->toIsoDate($eventDate),
                ]);
            }
        }

        /*
         * 1b. Fallback setoran legacy (jika ada)
         */
        if ($nasabah && Schema::hasTable('transaksi_penyetoran')) {
            $transactions = TransaksiPenyetoran::where('id_nasabah', $nasabah->id)
                ->orderByDesc('created_at')
                ->take($limit)
                ->get(['id', 'tgl_setor', 'total_berat_kg', 'total_koin', 'status', 'created_at']);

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
        }

        /*
         * 2. Aktivitas tukar saldo (Proyek 3)
         */
        if (Schema::hasTable('tukar_saldo')) {
            $tukarSaldo = DB::table('tukar_saldo')
                ->where('nasabah_id', $userId)
                ->orderByDesc('created_at')
                ->take($limit)
                ->get();

            foreach ($tukarSaldo as $row) {
                $status = strtoupper((string) ($row->status ?? ''));
                $title = match ($status) {
                    'BERHASIL' => 'Tukar saldo berhasil',
                    'DITOLAK', 'GAGAL' => 'Tukar saldo tidak disetujui',
                    default => 'Tukar saldo sedang diproses',
                };
                $amount = number_format((int) ($row->nominal ?? 0), 0, ',', '.');
                $tujuan = $row->nama_tujuan ?? $row->jenis_tujuan ?? 'Rekening/E-wallet';

                $activities->push([
                    'id' => 'tukar-saldo-' . $row->id,
                    'source' => 'penarikan',
                    'type' => 'penarikan',
                    'title' => $title,
                    'subtitle' => "Rp{$amount} • {$tujuan}",
                    'status' => $row->status,
                    'reference_id' => $row->id,
                    'created_at' => $this->toIsoDate($row->diproses_at ?? $row->created_at),
                ]);
            }
        }

        /*
         * 2b. Aktivitas penarikan saldo legacy
         */
        if (Schema::hasTable('penarikan_saldo')) {
            $withdrawals = PenarikanSaldo::where('id_pengguna', $userId)
                ->orderByDesc('created_at')
                ->take($limit)
                ->get(['id', 'jumlah_tarik', 'metode_bayar', 'status', 'tgl_penarikan', 'created_at']);

            foreach ($withdrawals as $withdrawal) {
                $status = strtolower((string) ($withdrawal->status ?? ''));

                if (in_array($status, ['selesai', 'berhasil', 'sukses', 'disetujui'], true)) {
                    $title = 'Penarikan saldo berhasil';
                } elseif (in_array($status, ['ditolak', 'batal', 'gagal'], true)) {
                    $title = 'Penarikan saldo ditolak';
                } else {
                    $title = 'Penarikan saldo sedang diproses';
                }

                $amount = number_format((float) ($withdrawal->jumlah_tarik ?? 0), 0, ',', '.');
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
        }

        /*
         * 3. Aktivitas dari notifikasi akun (mendukung kolom Proyek 3 `user_id`/`isi` & legacy `id_pengguna`/`pesan`)
         */
        if (Schema::hasTable('notifikasi')) {
            $notifications = Notifikasi::where(function ($q) use ($userId) {
                if (Schema::hasColumn('notifikasi', 'user_id')) {
                    $q->where('user_id', $userId);
                    if (Schema::hasColumn('notifikasi', 'id_pengguna')) {
                        $q->orWhere('id_pengguna', $userId);
                    }
                } else {
                    $q->where('id_pengguna', $userId);
                }
            })
                ->orderByDesc('created_at')
                ->take($limit)
                ->get();

            foreach ($notifications as $notification) {
                $isRead = ! empty($notification->dibaca_at) || ($notification->status_notifikasi ?? '') === 'dibaca';

                $activities->push([
                    'id' => 'notifikasi-' . $notification->id,
                    'source' => 'notifikasi',
                    'type' => $notification->tipe ?? 'informasi',
                    'title' => $notification->judul ?? 'Informasi akun',
                    'subtitle' => $notification->isi ?? $notification->pesan ?? '',
                    'status' => $isRead ? 'dibaca' : 'belum_dibaca',
                    'reference_id' => $notification->id,
                    'created_at' => $this->toIsoDate($notification->created_at),
                ]);
            }
        }

        $activities = $activities
            ->sortByDesc(fn (array $activity) => $activity['created_at'] ?? '')
            ->values()
            ->take($limit)
            ->values();

        return response()->json([
            'status' => true,
            'data' => $activities,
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
}
