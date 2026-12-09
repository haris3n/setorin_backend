<?php

namespace App\Mail;

use App\Models\OtpCode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $otpCode,
        public readonly string $purpose = OtpCode::TUJUAN_REGISTRASI,
        public readonly int $expiryMinutes = OtpCode::EXPIRY_MINUTES,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->purpose) {
            OtpCode::TUJUAN_LUPA_PASSWORD => 'Kode OTP Reset Password - Setor.in',
            OtpCode::TUJUAN_LUPA_PIN => 'Kode OTP Reset PIN - Setor.in',
            default => 'Kode OTP Verifikasi Akun - Setor.in',
        };

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $purposeLabel = match ($this->purpose) {
            OtpCode::TUJUAN_LUPA_PASSWORD => 'reset password akun Setor.in',
            OtpCode::TUJUAN_LUPA_PIN => 'reset PIN transaksi Setor.in',
            default => 'verifikasi pendaftaran akun Setor.in',
        };

        return new Content(
            view: 'emails.otp-verification',
            text: 'emails.otp-verification-text',
            with: [
                'recipientName' => $this->recipientName,
                'otpCode' => $this->otpCode,
                'purposeLabel' => $purposeLabel,
                'expiryMinutes' => $this->expiryMinutes,
            ],
        );
    }
}
