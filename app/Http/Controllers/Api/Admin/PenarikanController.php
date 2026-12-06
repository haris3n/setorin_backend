<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenarikanSaldo;
use App\Services\PenarikanSaldoService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PenarikanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PenarikanSaldo::with('pengguna');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $data = $query->orderByDesc('created_at')->paginate(20);

        return response()->json(['status' => true, 'data' => $data]);
    }

    public function setujui($id): JsonResponse
    {
        app(PenarikanSaldoService::class)->setujui((int) $id);

        return response()->json(['status' => true, 'message' => 'Penarikan berhasil disetujui.']);
    }

    public function tolak(Request $request, $id): JsonResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        app(PenarikanSaldoService::class)->tolak((int) $id, $data['alasan']);

        return response()->json(['status' => true, 'message' => 'Permintaan penarikan telah ditolak.']);
    }
}