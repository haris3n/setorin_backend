<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisSampah;
use App\Services\AdminSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HargaSampahController extends Controller
{
    /**
     * Menampilkan daftar jenis sampah & harga resmi.
     */
    public function index(Request $request): JsonResponse
    {
        $query = JenisSampah::query();

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        $harga = $query->orderBy('kategori')->orderBy('nama')->get();

        return response()->json([
            'status' => true,
            'data'   => $harga,
        ]);
    }

    /**
     * Menambahkan jenis sampah & harga baru.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama'       => 'required|string|max:255',
            'kategori'   => 'nullable|string|max:100',
            'satuan'     => 'sometimes|in:kg,liter',
            'harga_beli' => 'required|integer|min:0',
            'harga_jual' => 'nullable|integer|min:0',
            'aktif'      => 'sometimes|boolean',
        ]);

        $harga = JenisSampah::create([
            'nama'       => $data['nama'],
            'kategori'   => $data['kategori'] ?? 'Plastik',
            'satuan'     => $data['satuan'] ?? 'kg',
            'harga_beli' => (int) $data['harga_beli'],
            'harga_jual' => isset($data['harga_jual']) ? (int) $data['harga_jual'] : null,
            'aktif'      => $data['aktif'] ?? true,
        ]);

        AdminSyncService::logPriceChange(
            adminId: (int) $request->user()->id,
            record: $harga,
            oldBuy: null,
            oldSell: null,
            isCreate: true
        );

        return response()->json([
            'status'  => true,
            'message' => 'Jenis sampah & harga berhasil didaftarkan.',
            'data'    => $harga,
        ], 201);
    }

    /**
     * Update harga atau nama jenis sampah.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $harga = JenisSampah::findOrFail($id);

        $data = $request->validate([
            'nama'       => 'sometimes|string|max:255',
            'kategori'   => 'sometimes|string|max:100',
            'satuan'     => 'sometimes|in:kg,liter',
            'harga_beli' => 'sometimes|integer|min:0',
            'harga_jual' => 'nullable|integer|min:0',
            'aktif'      => 'sometimes|boolean',
        ]);

        $oldBuy = (int) $harga->harga_beli;
        $oldSell = $harga->harga_jual !== null ? (int) $harga->harga_jual : null;

        $harga->update($data);

        AdminSyncService::logPriceChange(
            adminId: (int) $request->user()->id,
            record: $harga->fresh(),
            oldBuy: $oldBuy,
            oldSell: $oldSell,
            isCreate: false
        );

        return response()->json([
            'status'  => true,
            'message' => 'Informasi harga sampah berhasil diperbarui.',
            'data'    => $harga,
        ]);
    }

    /**
     * Menonaktifkan jenis sampah agar tidak bisa dipilih saat transaksi.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $harga = JenisSampah::findOrFail($id);
        $harga->update(['aktif' => false]);

        AdminSyncService::logActivity(
            adminId: (int) $request->user()->id,
            jenis: 'delete',
            deskripsi: "Menonaktifkan jenis sampah {$harga->nama}",
            modul: 'harga_sampah',
            dataId: $harga->id
        );

        return response()->json([
            'status'  => true,
            'message' => 'Jenis sampah tersebut telah dinonaktifkan.',
        ]);
    }
}
