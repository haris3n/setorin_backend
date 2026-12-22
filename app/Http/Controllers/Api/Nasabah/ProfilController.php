<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\{Notifikasi, KontenEdukasi};
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfilController extends Controller
{
    /**
     * Tampilkan Profil Nasabah (termasuk Saldo, Bank Sampah, dan Koin)
     * GET /api/nasabah/profil
     */
    public function show(Request $request): JsonResponse
    {
        // Menggunakan eager loading agar query lebih efisien
        $user = $request->user()->load(['saldo', 'nasabah.bankSampah']);
        
        // Hitung total koin langsung dari relasi
        $totalKoin = (int) $user->koin()->sum('jumlah_koin');

        // Menggabungkan data user dengan total_koin tanpa merusak struktur array asli
        $userData = $user->toArray();
        $userData['total_koin'] = $totalKoin;
        $userData['has_pin'] = filled($user->pin_hash);

        return response()->json([
            'status' => true,
            'data'   => $userData
        ]);
    }

    /**
     * Update Data Profil
     * POST/PUT /api/nasabah/profil/update
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama'       => 'sometimes|string|max:255',
            'no_telepon' => 'sometimes|string|max:30|unique:users,no_telepon,' . $user->id,
            'alamat'     => 'sometimes|string',
        ]);

        $payload = $validated;
        if (array_key_exists('no_telepon', $validated)) {
            $payload['no_hp'] = $validated['no_telepon'];
        }

        $user->update($payload);

        return response()->json([
            'status'  => true,
            'message' => 'Profil berhasil diperbarui.',
            'data'    => $user->only('nama', 'no_telepon', 'no_hp', 'alamat'),
        ]);
    }

    /**
     * List Notifikasi Nasabah
     * GET /api/nasabah/notifikasi
     */
    public function notifikasi(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $query = Notifikasi::query()->where(function ($q) use ($userId) {
            if (Schema::hasColumn('notifikasi', 'user_id')) {
                $q->where('user_id', $userId);
                if (Schema::hasColumn('notifikasi', 'id_pengguna')) {
                    $q->orWhere('id_pengguna', $userId);
                }
            } else {
                $q->where('id_pengguna', $userId);
            }
        });

        $notifications = (clone $query)
            ->orderByDesc('created_at')
            ->paginate(15);

        $notifications->getCollection()->transform(function ($item) {
            $item->pesan = $item->isi ?? $item->pesan;
            $item->status_notifikasi = ! empty($item->dibaca_at)
                ? 'dibaca'
                : ($item->status_notifikasi ?? 'belum_dibaca');

            return $item;
        });

        // Tandai yang belum dibaca secara otomatis saat halaman dibuka
        $markRead = [];
        if (Schema::hasColumn('notifikasi', 'status_notifikasi')) {
            $markRead['status_notifikasi'] = 'dibaca';
        }
        if (Schema::hasColumn('notifikasi', 'dibaca_at')) {
            $markRead['dibaca_at'] = now();
        }
        if (! empty($markRead)) {
            (clone $query)->where(function ($q) {
                if (Schema::hasColumn('notifikasi', 'dibaca_at')) {
                    $q->whereNull('dibaca_at');
                }
                if (Schema::hasColumn('notifikasi', 'status_notifikasi')) {
                    $q->orWhere('status_notifikasi', 'belum_dibaca');
                }
            })->update($markRead);
        }

        return response()->json([
            'status' => true,
            'data'   => $notifications,
        ]);
    }

    /**
     * List Konten Edukasi untuk Nasabah
     * GET /api/nasabah/edukasi
     */
    public function edukasi(): JsonResponse
    {
        $konten = KontenEdukasi::where('status', 'published')
            ->orderByDesc('tgl_publikasi')
            ->paginate(10);

        if ($konten->isEmpty() && Schema::hasTable('edukasi')) {
            $edukasiP3 = DB::table('edukasi')
                ->whereIn('status', ['terbit', 'published'])
                ->orderByDesc('terbit_at')
                ->orderByDesc('id')
                ->paginate(10);

            $edukasiP3->getCollection()->transform(function ($item) {
                $item->tgl_publikasi = $item->terbit_at ?? $item->created_at;

                return $item;
            });

            return response()->json([
                'status' => true,
                'data'   => $edukasiP3,
            ]);
        }

        return response()->json([
            'status' => true,
            'data'   => $konten,
        ]);
    }
}