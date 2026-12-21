<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PinTransaksiController extends Controller
{
    /**
     * Membuat PIN transaksi baru atau mengubah PIN yang sudah ada.
     * POST /api/nasabah/saldo/set-pin
     */
    public function set(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'digits:6'],
            'pin_lama' => ['nullable', 'digits:6'],
        ]);

        $user = $request->user();
        $hasPin = filled($user->pin_hash);

        if ($hasPin) {
            if (empty($validated['pin_lama'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'PIN lama wajib diisi untuk mengubah PIN.',
                ], 422);
            }

            if (! Hash::check($validated['pin_lama'], $user->pin_hash)) {
                return response()->json([
                    'status' => false,
                    'message' => 'PIN lama yang Anda masukkan salah.',
                ], 422);
            }
        }

        $user->forceFill([
            'pin_hash' => Hash::make($validated['pin']),
            'pin_gagal' => 0,
            'pin_terkunci_sampai' => null,
        ])->save();

        return response()->json([
            'status' => true,
            'message' => $hasPin
                ? 'PIN transaksi berhasil diubah.'
                : 'PIN transaksi berhasil dibuat.',
        ]);
    }
}
