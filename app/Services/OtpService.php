<?php

namespace App\Services;

use App\Exceptions\OtpException;
use App\Mail\OtpVerificationMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OtpService
{
    /**
     * Buat kode OTP 6 digit ter-hash dan kirimkan ke email pengguna.
     *
     * @return array{otp: OtpCode, expired_in_seconds: int, resend_after_seconds: int}
     */
    public function send(User $user, string $tujuan = OtpCode::TUJUAN_REGISTRASI): array
    {
        $email = $this->normalizeEmail($user->email);

        $cooldownRemaining = $this->remainingCooldownSeconds($email, $tujuan);
        if ($cooldownRemaining > 0) {
            throw new OtpException(
                "Tunggu {$cooldownRemaining} detik sebelum meminta kode OTP baru.",
                429,
                ['retry_after' => $cooldownRemaining]
            );
        }

        // Nonaktifkan OTP aktif sebelumnya untuk email & tujuan yang sama
        OtpCode::where('email', $email)
            ->where('tujuan', $tujuan)
            ->whereNull('digunakan_at')
            ->where('kedaluwarsa', '>', now())
            ->update(['kedaluwarsa' => now()]);

        $plainOtp = $this->generateCode();

        $otpRecord = OtpCode::create([
            'user_id' => $user->id,
            'email' => $email,
            'tujuan' => $tujuan,
            'kode_hash' => Hash::make($plainOtp),
            'kedaluwarsa' => now()->addMinutes(OtpCode::EXPIRY_MINUTES),
            'percobaan' => 0,
            'digunakan_at' => null,
        ]);

        try {
            Mail::to($email)->send(new OtpVerificationMail(
                recipientName: $user->nama,
                otpCode: $plainOtp,
                purpose: $tujuan,
                expiryMinutes: OtpCode::EXPIRY_MINUTES,
            ));
        } catch (Throwable $e) {
            // Hapus record OTP yang gagal dikirim agar tidak memicu jeda kirim ulang
            $otpRecord->delete();

            // Jangan pernah mencatat kode OTP plaintext di log
            Log::error('Gagal mengirim email OTP.', [
                'user_id' => $user->id,
                'tujuan' => $tujuan,
                'mailer' => config('mail.default'),
                'error' => $e->getMessage(),
            ]);

            throw new OtpException(
                'Gagal mengirim email OTP. Layanan email sedang bermasalah atau konfigurasi mail perlu diperbarui.',
                503,
                [],
                $e
            );
        }

        return [
            'otp' => $otpRecord,
            'expired_in_seconds' => OtpCode::EXPIRY_MINUTES * 60,
            'resend_after_seconds' => OtpCode::RESEND_COOLDOWN_SECONDS,
        ];
    }

    /**
     * Verifikasi kode OTP untuk email & tujuan tertentu.
     */
    public function verify(string $email, string $kodeOtp, string $tujuan = OtpCode::TUJUAN_REGISTRASI): OtpCode
    {
        $normalizedEmail = $this->normalizeEmail($email);

        $otp = OtpCode::where('email', $normalizedEmail)
            ->where('tujuan', $tujuan)
            ->whereNull('digunakan_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            throw new OtpException('Kode OTP tidak ditemukan. Silakan minta kode OTP baru.', 422);
        }

        if ($otp->isExpired()) {
            throw new OtpException('Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.', 422);
        }

        if ($otp->hasExceededAttempts()) {
            throw new OtpException(
                'Batas percobaan OTP tercapai. Silakan kirim ulang kode OTP baru.',
                429,
                ['sisa_percobaan' => 0]
            );
        }

        if (! Hash::check($kodeOtp, $otp->kode_hash)) {
            $otp->increment('percobaan');
            $remainingAttempts = max(0, OtpCode::MAX_ATTEMPTS - $otp->percobaan);

            if ($remainingAttempts === 0) {
                throw new OtpException(
                    'Kode OTP salah dan batas percobaan telah habis. Silakan kirim ulang kode OTP baru.',
                    429,
                    ['sisa_percobaan' => 0]
                );
            }

            throw new OtpException(
                "Kode OTP tidak valid. Sisa percobaan: {$remainingAttempts}.",
                422,
                ['sisa_percobaan' => $remainingAttempts]
            );
        }

        $otp->update(['digunakan_at' => now()]);

        return $otp;
    }

    /**
     * Hitung sisa detik jeda kirim ulang OTP.
     */
    public function remainingCooldownSeconds(string $email, string $tujuan = OtpCode::TUJUAN_REGISTRASI): int
    {
        $latest = OtpCode::where('email', $this->normalizeEmail($email))
            ->where('tujuan', $tujuan)
            ->latest('id')
            ->first();

        if (! $latest || ! $latest->created_at) {
            return 0;
        }

        $nextAllowedAt = $latest->created_at->copy()->addSeconds(OtpCode::RESEND_COOLDOWN_SECONDS);

        if ($nextAllowedAt->isFuture()) {
            return max(1, (int) ceil(now()->diffInSeconds($nextAllowedAt, false)));
        }

        return 0;
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }
}
