<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\{BankSampah, Nasabah, TransaksiPenyetoran};
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransaksiController extends Controller
{
    /**
     * Menampilkan daftar Bank Sampah yang aktif beserta jadwal dan harganya.
     * GET /api/nasabah/bank-sampah
     */
    public function listBankSampah(): JsonResponse
    {
        $hargaProyek3 = [];
        if (Schema::hasTable('jenis_sampah')) {
            $hargaProyek3 = DB::table('jenis_sampah')
                ->where('aktif', true)
                ->orderBy('kategori')
                ->orderBy('nama')
                ->get()
                ->map(function ($row) {
                    return [
                        'id'           => $row->id,
                        'nama'         => $row->nama,
                        'jenis_sampah' => $row->nama,
                        'kategori'     => $row->kategori,
                        'satuan'       => $row->satuan ?? 'kg',
                        'harga_beli'   => (int) $row->harga_beli,
                        'harga_per_kg' => (int) $row->harga_beli,
                        'status'       => 'aktif',
                        'updated_at'   => $row->updated_at,
                    ];
                })
                ->values()
                ->all();
        }

        $jadwalProyek3 = [];
        if (Schema::hasTable('jadwal_setor')) {
            $today = CarbonImmutable::now('Asia/Jakarta')->format('Y-m-d');
            $jadwalProyek3 = DB::table('jadwal_setor')
                ->where('aktif', true)
                ->where('ditutup_darurat', false)
                ->where('tanggal', '>=', $today)
                ->orderBy('tanggal')
                ->orderBy('jam_buka')
                ->get()
                ->map(function ($row) {
                    $label = CarbonImmutable::parse($row->tanggal, 'Asia/Jakarta')
                        ->locale('id')
                        ->isoFormat('dddd, D MMM YYYY');

                    return [
                        'id'              => $row->id,
                        'hari'            => $label,
                        'tanggal'         => $row->tanggal,
                        'jam_buka'        => $row->jam_buka,
                        'jam_tutup'       => $row->jam_tutup,
                        'catatan'         => $row->catatan,
                        'ditutup_darurat' => (bool) $row->ditutup_darurat,
                    ];
                })
                ->values()
                ->all();
        }

        $bankSampah = collect();
        if (Schema::hasTable('bank_sampah')) {
            $bankSampah = BankSampah::where('status', 'aktif')
                ->with([
                    'jadwalOperasional',
                    'hargaSampah' => function ($query) {
                        $query->where('status', 'aktif');
                    },
                ])
                ->get()
                ->map(function ($bank) use ($hargaProyek3, $jadwalProyek3) {
                    $data = $bank->toArray();
                    if (! empty($hargaProyek3)) {
                        $data['harga_sampah'] = $hargaProyek3;
                    }
                    if (! empty($jadwalProyek3)) {
                        $data['jadwal_operasional'] = $jadwalProyek3;
                    }

                    return $data;
                });
        }

        $hasRumahHijau = $bankSampah->contains(function ($bank) {
            return str_contains(strtolower((string) ($bank['nama_bank'] ?? '')), 'rumah hijau');
        });

        if (! $hasRumahHijau) {
            $bankSampah->prepend([
                'id'                 => 1,
                'nama_bank'          => 'Bank Sampah Rumah Hijau',
                'alamat'             => 'Perumahan Glayem Village C 25-26, Sindang, Kec. Sindang, Kabupaten Indramayu, Jawa Barat 45222',
                'no_telepon'         => '087874948049',
                'status'             => 'aktif',
                'harga_sampah'       => $hargaProyek3,
                'jadwal_operasional' => $jadwalProyek3,
            ]);
        }

        return response()->json([
            'status' => true,
            'data'   => $bankSampah->values(),
        ]);
    }

    /**
     * Nasabah memilih Bank Sampah sebagai tempat penyetoran utama.
     * POST /api/nasabah/bank-sampah/pilih
     */
    public function pilihBankSampah(Request $request): JsonResponse
    {
        $request->validate([
            'id_bank_sampah' => 'required|exists:bank_sampah,id'
        ]);

        $nasabah = $request->user()->nasabah;

        if (!$nasabah) {
            return response()->json([
                'status'  => false,
                'message' => 'Profil nasabah tidak ditemukan.'
            ], 404);
        }

        $nasabah->update([
            'id_bank_sampah' => $request->id_bank_sampah
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Bank sampah berhasil dipilih sebagai mitra.'
        ]);
    }

    /**
     * Melihat riwayat transaksi penyetoran nasabah.
     * GET /api/nasabah/transaksi
     */
    public function riwayat(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        if (Schema::hasTable('setoran')) {
            $setoran = \App\Models\Setoran::where('nasabah_id', $userId)
                ->with('detail')
                ->orderByDesc('created_at')
                ->paginate(15);

            return response()->json([
                'status' => true,
                'data'   => $setoran,
            ]);
        }

        $nasabah = $request->user()->nasabah;

        if (! $nasabah) {
            return response()->json([
                'status'  => false,
                'message' => 'Data nasabah tidak tersedia.',
            ], 404);
        }

        $transaksi = TransaksiPenyetoran::where('id_nasabah', $nasabah->id)
            ->with([
                'detail.hargaSampah',
                'bankSampah',
                'petugas.pengguna' => function ($q) {
                    $q->select('id', 'nama');
                },
            ])
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json([
            'status' => true,
            'data'   => $transaksi,
        ]);
    }

    /**
     * Nasabah melaporkan rencana penyetoran (Pre-transaction).
     * POST /api/nasabah/laporan-sampah
     */
    public function laporkanSampah(Request $request): JsonResponse
    {
        $request->validate([
            'jenis_sampah' => 'required|string',
            'jumlah_item'  => 'required|integer|min:1',
            'catatan'      => 'nullable|string',
        ]);

        // Catatan: Sesuai arsitektur Setor.in, laporan ini bersifat informatif.
        // Transaksi finansial (saldo/koin) baru akan digenerate oleh Petugas 
        // melalui TransaksiPetugasController saat verifikasi fisik sampah.

        return response()->json([
            'status'  => true,
            'message' => 'Laporan rencana setoran berhasil dikirim. Silakan datang ke Bank Sampah terkait.'
        ]);
    }
}