<?php

namespace App\Http\Controllers\Api\Nasabah;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fcm_token' => [
                'required',
                'string',
                'max:4096',
            ],
            'platform' => [
                'required',
                'in:android,ios',
            ],
        ]);

        $userId = (int) $request->user()->id;

        DB::table('perangkat')->updateOrInsert(
            [
                'fcm_token' => $data['fcm_token'],
            ],
            [
                'user_id' => $userId,
                'platform' => $data['platform'],
                'last_seen' => now(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Token notifikasi berhasil disimpan.',
        ]);
    }
}