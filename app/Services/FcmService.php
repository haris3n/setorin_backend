<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class FcmService
{
    public function sendToUser(
        int $userId,
        string $title,
        string $body,
        array $data = []
    ): void {
        $tokens = DB::table('perangkat')
            ->where('user_id', $userId)
            ->pluck('fcm_token');

        if ($tokens->isEmpty()) {
            return;
        }

        try {
            $credentials = config('services.firebase.credentials');

            if (! $credentials) {
                Log::warning(
                    'FIREBASE_CREDENTIALS belum dikonfigurasi.'
                );

                return;
            }

            $messaging = (new Factory())
                ->withServiceAccount($credentials)
                ->createMessaging();

            foreach ($tokens as $token) {
                try {
                    $message = CloudMessage::new()
                        ->withNotification(
                            Notification::create($title, $body)
                        )
                        ->withData($this->stringifyData($data))
                        ->withToken($token);

                    $messaging->send($message);

                    DB::table('perangkat')
                        ->where('fcm_token', $token)
                        ->update([
                            'last_seen' => now(),
                            'updated_at' => now(),
                        ]);
                } catch (Throwable $exception) {
                    Log::warning(
                        'Pengiriman FCM ke satu perangkat gagal.',
                        [
                            'user_id' => $userId,
                            'error' => $exception->getMessage(),
                        ]
                    );
                }
            }
        } catch (Throwable $exception) {
            // Push gagal tidak boleh membatalkan proses transaksi.
            Log::error(
                'Inisialisasi atau pengiriman FCM gagal.',
                [
                    'user_id' => $userId,
                    'error' => $exception->getMessage(),
                ]
            );
        }
    }

    private function stringifyData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $result[(string) $key] = is_scalar($value)
                ? (string) $value
                : json_encode(
                    $value,
                    JSON_UNESCAPED_UNICODE
                );
        }

        return $result;
    }
}