<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP Setor.in</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#15803d;padding:24px 32px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:0.3px;">Setor.in</h1>
                            <p style="margin:6px 0 0;color:#dcfce7;font-size:13px;">Bank Sampah Rumah Hijau</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">
                                Halo <strong>{{ $recipientName }}</strong>,
                            </p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#374151;">
                                Gunakan kode OTP berikut untuk menyelesaikan {{ $purposeLabel }} Anda:
                            </p>
                            <div style="background-color:#f0fdf4;border:1px dashed #16a34a;border-radius:10px;padding:20px;text-align:center;margin:0 0 24px;">
                                <span style="display:inline-block;font-size:34px;font-weight:700;letter-spacing:8px;color:#14532d;font-family:'Courier New',Courier,monospace;">
                                    {{ $otpCode }}
                                </span>
                            </div>
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#4b5563;">
                                Kode ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280;">
                                Demi keamanan akun Anda, jangan bagikan kode ini kepada siapa pun. Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f9fafb;padding:16px 32px;text-align:center;border-top:1px solid #e5e7eb;">
                            <p style="margin:0;font-size:12px;color:#9ca3af;">
                                Email ini dikirim otomatis oleh sistem Setor.in. Mohon tidak membalas email ini.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
