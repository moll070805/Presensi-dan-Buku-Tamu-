<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kode OTP</title>
</head>
<body style="margin:0;padding:0;background:#eef3fb;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3fb;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 6px 24px rgba(11,44,83,0.08);">
                    <tr>
                        <td style="background:#0B2C53;padding:24px;text-align:center;">
                            <div style="display:inline-block;width:44px;height:44px;line-height:44px;border-radius:50%;background:#1E40AF;color:#ffffff;font-weight:700;font-size:16px;letter-spacing:1px;">AM</div>
                            <div style="margin-top:10px;color:#ffffff;font-size:16px;font-weight:700;letter-spacing:1px;">{{ $appLabel }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px 8px;">
                            <h1 style="margin:0;font-size:20px;color:#0B2C53;">Kode Verifikasi Anda</h1>
                            <p style="margin:12px 0 0;font-size:14px;line-height:1.6;color:#475569;">
                                @if ($recipientName)
                                    Halo <strong>{{ $recipientName }}</strong>,
                                @else
                                    Halo,
                                @endif
                                <br>Gunakan kode berikut untuk memverifikasi permintaan <strong>{{ $purpose }}</strong> pada {{ $appName }}.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 28px;">
                            <div style="display:inline-block;padding:16px 14px;border:1px solid #dbeafe;background:#f8faff;border-radius:12px;">
                                <span style="font-size:32px;font-weight:700;letter-spacing:10px;color:#0B2C53;font-family:'Courier New',monospace;">{{ $otp }}</span>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 24px;">
                            <p style="margin:0 0 14px;font-size:13px;color:#475569;text-align:center;">
                                Kode ini berlaku selama <strong>{{ $ttlMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                            </p>
                            <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;">
                                <p style="margin:0;font-size:12.5px;line-height:1.6;color:#92400e;">
                                    <strong>Peringatan keamanan:</strong> Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai admin. Petugas {{ $appLabel }} tidak pernah meminta kode OTP Anda.
                                </p>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 28px 28px;">
                            <p style="margin:0;font-size:12.5px;line-height:1.6;color:#94a3b8;">
                                Jika Anda tidak merasa meminta kode ini, abaikan email ini dan password Anda tidak akan berubah.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f1f5f9;padding:16px 28px;text-align:center;">
                            <p style="margin:0;font-size:11.5px;color:#64748b;">&copy; {{ date('Y') }} {{ $appName }}</p>
                        </td>
                    </tr>
                </table>
                <p style="max-width:520px;margin:14px auto 0;font-size:11px;color:#94a3b8;text-align:center;">
                    Email otomatis. Mohon tidak membalas pesan ini.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
