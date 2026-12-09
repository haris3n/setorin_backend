# Panduan Konfigurasi & Pembaruan Token Email OTP (Setor.in Backend)

Backend Setor.in mengirim kode OTP 6 digit ke email pengguna melalui Laravel Mail (`MAIL_MAILER=smtp`) menggunakan [OtpService.php](../app/Services/OtpService.php) dan [OtpVerificationMail.php](../app/Mail/OtpVerificationMail.php).

## 1. Memperbarui / Mengganti Token Email di `.env`

### Opsi A — Gmail SMTP (App Password, Gratis & Praktis)
Cocok untuk kirim OTP ke semua alamat email tanpa perlu domain khusus:
1. Buka akun Google pengirim -> **Kelola Akun Google** -> **Keamanan**.
2. Aktifkan **Verifikasi 2 Langkah** (*2-Step Verification*).
3. Cari menu **Sandi Aplikasi** (*App Passwords*), buat sandi baru (misalnya `Setorin Backend`), lalu salin kode 16 karakter.
4. Isi file `.env` (lokal maupun VPS):

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=setorin8@gmail.com
MAIL_PASSWORD=xxxxxxxxxxxxxxxx
MAIL_TIMEOUT=15
MAIL_FROM_ADDRESS="setorin8@gmail.com"
MAIL_FROM_NAME="Setor.in"
```

### Opsi B — Brevo SMTP (Gratis 300 Email/Hari)
1. Masuk ke dashboard Brevo -> **SMTP & API** -> tab **SMTP**.
2. Buat **SMTP Key** baru (token `xsmtpsib-...`) dan pastikan alamat pengirim (*Sender*) sudah diverifikasi di Brevo.
3. Isi file `.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=login-smtp-anda@smtp-brevo.com
MAIL_PASSWORD=xsmtpsib-xxxxxxxxxxxxxxxx
MAIL_TIMEOUT=15
MAIL_FROM_ADDRESS=noreply@domainanda.com
MAIL_FROM_NAME="Setor.in"
```

## 2. Terapkan Perubahan & Uji Pengiriman

Setelah mengubah `.env`:

```bash
php artisan config:clear
php artisan otp:test-mail emailtujuan@gmail.com
```

Jika menggunakan Docker di VPS, jalankan dari folder aplikasi di server:

```bash
docker compose restart app
docker compose exec -T app php artisan config:clear
docker compose exec -T app php artisan otp:test-mail emailtujuan@gmail.com
```

## 3. Endpoint API OTP untuk Mobile

Kedua pola route (`/api/...` dan `/api/auth/...`) didukung secara penuh:

- `POST /api/register` atau `POST /api/auth/register`
  - Membuat akun berstatus `pending`, menyimpan OTP 6 digit ter-hash di tabel `otp_codes` (masa berlaku 5 menit), dan mengirim kode OTP ke email.
  - Tidak mengembalikan `otp_dev` pada respons maupun log.
  - Jika pengiriman email gagal (misalnya token SMTP kedaluwarsa), transaksi registrasi di-rollback dan API mengembalikan status `503`.
- `POST /api/verify-otp` atau `POST /api/auth/verify-otp`
  - Payload: `{ "email": "...", "kode_otp": "123456" }` (field alias `otp` juga didukung).
  - Maksimal 5 kali percobaan salah; jika benar, akun diaktifkan, `email_verified_at` & `kode_qr` diisi, serta role `nasabah`, profil `nasabah`, `saldo`, dan `saldo_nasabah` diinisialisasi.
- `POST /api/resend-otp` atau `POST /api/auth/resend-otp`
  - Payload: `{ "email": "..." }`
  - Mengirim OTP baru untuk akun yang masih `pending` (OTP lama otomatis dinonaktifkan), dengan jeda kirim ulang 60 detik (`429` + `retry_after` jika terlalu cepat).
