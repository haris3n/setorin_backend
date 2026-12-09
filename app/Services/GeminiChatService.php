<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiChatService
{
    public function reply(
        string $message,
        array $history = [],
        string $faqContext = ''
    ): string {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model');
        $timeout = (int) config('services.gemini.timeout', 12);

        if (! $apiKey || ! $model) {
            throw new RuntimeException(
                'Konfigurasi Gemini belum tersedia.'
            );
        }

        $systemInstruction = <<<PROMPT
Kamu adalah SetoBot, asisten aplikasi Setor.in.

Jawab menggunakan bahasa Indonesia yang ramah, jelas, dan singkat.

Kamu hanya boleh menjawab tentang:
- pemilahan dan pengelolaan sampah;
- lingkungan;
- cara menggunakan aplikasi Setor.in;
- FAQ layanan Setor.in dan Rumah Hijau.

Jika pertanyaan di luar topik tersebut, tolak dengan sopan.

Jangan meminta atau mengungkap:
- PIN;
- OTP;
- password;
- nomor rekening;
- saldo pribadi;
- riwayat transaksi pribadi;
- data pribadi pengguna.

Jika tidak mengetahui jawabannya, arahkan pengguna untuk menghubungi petugas.

FAQ:
{$faqContext}
PROMPT;

        $contents = [];

        foreach (array_slice($history, -10) as $item) {
            $role = $item['role'] ?? null;
            $content = $item['content'] ?? '';

            if (! in_array($role, ['user', 'assistant'], true)) {
                continue;
            }

            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => [
                    [
                        'text' => (string) $content,
                    ],
                ],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [
                [
                    'text' => $message,
                ],
            ],
        ];

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            rawurlencode($model)
        );

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withQueryParameters([
                'key' => $apiKey,
            ])
            ->post($url, [
                'systemInstruction' => [
                    'parts' => [
                        [
                            'text' => $systemInstruction,
                        ],
                    ],
                ],
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => 500,
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Gemini gagal memberikan jawaban.'
            );
        }

        $reply = data_get(
            $response->json(),
            'candidates.0.content.parts.0.text'
        );

        if (! is_string($reply) || trim($reply) === '') {
            throw new RuntimeException(
                'Gemini tidak mengembalikan jawaban.'
            );
        }

        return trim($reply);
    }
}