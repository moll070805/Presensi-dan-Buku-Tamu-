@php($a = $account)
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#F1F5F9;font-family:Arial,sans-serif;color:#11234D">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border:1px solid #E2E8F0;border-radius:16px;overflow:hidden">
<tr><td style="background:#11234D;color:#fff;padding:32px 28px;text-align:center">
<h1 style="margin:0;font-size:20px;letter-spacing:1px">DISKOMINSA ACEH</h1>
<p style="margin:6px 0 0;font-size:13px;color:#CBD5E1">Sistem Absensi Peserta Magang</p>
</td></tr>
<tr><td style="padding:24px 28px;text-align:center">
<div style="display:inline-block;width:64px;height:64px;border-radius:50%;background:#DCFCE7;line-height:64px;text-align:center;font-size:32px;color:#16A34A;font-weight:bold">&#10003;</div>
<h2 style="margin:16px 0 4px;font-size:24px;color:#11234D">Akun Anda Berhasil Dibuat!</h2>
</td></tr>
<tr><td style="padding:0 28px 8px">
<p style="margin:0 0 8px">Yth. Bapak/Ibu <strong>{{ $a['name'] }}</strong>,</p>
<p style="margin:0 0 16px">Kami informasikan bahwa akun Anda telah berhasil dibuat oleh Administrator dan resmi terdaftar pada Sistem Absensi Peserta Magang Diskominsa Aceh. Akun Anda sudah aktif dan dapat langsung digunakan.</p>
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;border-radius:12px;overflow:hidden"><tr><td style="padding:16px">
<table width="100%" cellpadding="7">
<tr><td style="color:#64748B;font-size:13px;width:45%">Nama Lengkap</td><td style="color:#11234D;font-weight:600">{{ $a['name'] }}</td></tr>
<tr><td colspan="2" style="padding:0"><hr style="border:none;border-top:1px solid #E2E8F0;margin:2px 0"></td></tr>
<tr><td style="color:#64748B;font-size:13px">Username</td><td style="color:#11234D;font-weight:600">{{ $a['username'] }}</td></tr>
<tr><td colspan="2" style="padding:0"><hr style="border:none;border-top:1px solid #E2E8F0;margin:2px 0"></td></tr>
<tr><td style="color:#64748B;font-size:13px">Email</td><td style="color:#11234D">{{ $a['email'] ?: '-' }}</td></tr>
<tr><td colspan="2" style="padding:0"><hr style="border:none;border-top:1px solid #E2E8F0;margin:2px 0"></td></tr>
<tr><td style="color:#64748B;font-size:13px">Password Awal</td><td style="color:#11234D;font-weight:600">{{ $a['password'] }}</td></tr>
<tr><td colspan="2" style="padding:0"><hr style="border:none;border-top:1px solid #E2E8F0;margin:2px 0"></td></tr>
<tr><td style="color:#64748B;font-size:13px">Role / Hak Akses</td><td style="color:#11234D;font-weight:600">{{ $a['role_label'] }}</td></tr>
<tr><td colspan="2" style="padding:0"><hr style="border:none;border-top:1px solid #E2E8F0;margin:2px 0"></td></tr>
<tr><td style="color:#64748B;font-size:13px">Tanggal Pembuatan</td><td style="color:#11234D">{{ $a['created_at']->timezone(config('app.timezone'))->format('d/m/Y H:i') }} WIB</td></tr>
<tr><td colspan="2" style="padding:0"><hr style="border:none;border-top:1px solid #E2E8F0;margin:2px 0"></td></tr>
<tr><td style="color:#64748B;font-size:13px">Status Akun</td><td style="color:{{ $a['status'] === 'Aktif' ? '#16A34A' : '#6B7280' }};font-weight:600">{{ $a['status'] }}</td></tr>
</table>
</td></tr></table>
</td></tr>
<tr><td style="padding:16px 28px;text-align:center">
<a href="{{ $a['login_url'] }}" style="display:inline-block;background:#203987;color:#fff;padding:13px 24px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px">Masuk ke Sistem</a>
</td></tr>
<tr><td style="padding:0 28px 8px">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#FFF7E6;border-radius:12px;overflow:hidden"><tr><td style="padding:16px">
<p style="margin:0 0 6px;color:#92400E;font-weight:700;font-size:14px">&#128274; Informasi Keamanan Akun</p>
<p style="margin:0;color:#78350F;font-size:13px">Password tersebut merupakan password awal yang dibuat oleh Administrator. Demi keamanan, segera ganti password awal dengan password pribadi setelah berhasil masuk. Anda dapat mengganti password mandiri melalui menu Profil Saya &rarr; Ubah Password.</p>
<ul style="margin:8px 0 0;padding-left:18px;font-size:13px;color:#78350F">
<li>Jangan membagikan password atau kode OTP kepada siapa pun.</li>
<li>Hubungi Administrator jika mengalami kendala akses.</li>
</ul>
</td></tr></table>
</td></tr>
<tr><td style="padding:16px 28px 24px;text-align:center">
<p style="margin:0 0 4px;font-size:14px">Terima kasih atas perhatian dan kerja sama Anda.</p>
<p style="margin:0;font-size:14px">Hormat kami,<br><strong>Admin</strong><br>Aplikasi Absensi Diskominsa Aceh</p>
</td></tr>
<tr><td style="background:#F1F5F9;padding:14px 28px;text-align:center;font-size:11px;color:#94A3B8">
Email ini dikirim secara otomatis oleh sistem.<br>&copy; {{ date('Y') }} Diskominsa Aceh &mdash; Sistem Absensi Peserta Magang.
</td></tr>
</table>
</td></tr></table>
</body></html>