<?php

namespace App\Console\Commands;

use App\Mail\OtpVerificationMail;
use App\Models\OtpCode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestOtpMail extends Command
{
    protected $signature = 'otp:test-mail {email : Alamat email tujuan pengujian}';

    protected $description = 'Uji pengiriman email OTP menggunakan konfigurasi MAIL_* saat ini';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Alamat email tidak valid: {$email}");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');
        $port = (string) config('mail.mailers.smtp.port');
        $fromAddress = (string) config('mail.from.address');

        $this->info('Konfigurasi Mail aktif:');
        $this->line("  Mailer : {$mailer}");
        if ($mailer === 'smtp') {
            $this->line("  Host   : {$host}:{$port}");
        }
        $this->line("  From   : {$fromAddress}");

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("MAIL_MAILER masih '{$mailer}'. Email tidak akan terkirim ke inbox nyata — ubah ke 'smtp' di .env lalu jalankan 'php artisan config:clear'.");
        }

        $sampleCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($email)->send(new OtpVerificationMail(
                recipientName: 'Pengguna Uji Setor.in',
                otpCode: $sampleCode,
                purpose: OtpCode::TUJUAN_REGISTRASI,
                expiryMinutes: OtpCode::EXPIRY_MINUTES,
            ));
        } catch (Throwable $e) {
            $this->error('Gagal mengirim email OTP uji:');
            $this->line($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Email OTP uji berhasil diproses ke {$email}.");

        return self::SUCCESS;
    }
}
