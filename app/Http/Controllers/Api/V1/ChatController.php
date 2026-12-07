<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\GeminiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ChatController extends Controller
{
    public function __construct(
        private GeminiChatService $gemini
    ) {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => [
                'required',
                'string',
                'max:500',
            ],
            'history' => [
                'sometimes',
                'array',
                'max:10',
            ],
            'history.*.role' => [
                'required',
                'in:user,assistant',
            ],
            'history.*.content' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $user = $request->user();

        $rateLimitKey = 'chatbot:' . $user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            return response()->json([
                'status' => false,
                'message' => 'Batas pertanyaan tercapai. Coba lagi sebentar.',
            ], 429);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $message = trim($validated['message']);

        if ($this->containsSensitiveData($message)) {
            return response()->json([
                'status' => false,
                'message' => 'Jangan kirim OTP, PIN, password, atau nomor rekening ke chatbot.',
            ], 422);
        }

        try {
            $reply = $this->gemini->reply(
                message: $message,
                history: array_slice(
                    $validated['history'] ?? [],
                    -10
                ),
                faqContext: $this->faqContext(),
            );

            return response()->json([
                'status' => true,
                'data' => [
                    'reply' => $reply,
                ],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Asisten sedang tidak tersedia. Coba lagi beberapa saat.',
            ], 503);
        }
    }

    private function containsSensitiveData(string $message): bool
    {
        $sensitiveWords = [
            'otp',
            'pin',
            'password',
            'kata sandi',
            'nomor rekening',
            'rekening',
        ];

        foreach ($sensitiveWords as $word) {
            if (stripos($message, $word) !== false) {
                return true;
            }
        }

        return preg_match('/\b\d{6}\b/', $message) === 1;
    }

    private function faqContext(): string
    {
        return implode("\n", [
            '- Sampah harus dibawa dalam keadaan bersih dan sudah dipilah.',
            '- Nasabah membawa sampah ke bank sampah untuk ditimbang petugas.',
            '- Harga ditentukan berdasarkan jenis sampah dan harga aktif.',
            '- Hasil setoran masuk setelah proses verifikasi petugas.',
            '- Pertanyaan tentang akun atau transaksi diarahkan ke petugas.',
        ]);
    }
}