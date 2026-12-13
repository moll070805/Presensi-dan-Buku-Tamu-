<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#ecf1f9;font-family:Arial,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px">
    <tr>
        <td align="center">
            <table width="600" style="max-width:600px;background:#fff;padding:28px;border-radius:12px;color:#10234d">
                <tr>
                    <td>
                        <h2>Password berhasil diubah</h2>
                        <p>Halo, {{ $account['name'] }}.</p>
                        <p>Password akun Anda pada Sistem Absensi Peserta Magang telah berhasil diperbarui.</p>
                        <p>Username: <strong>{{ $account['username'] }}</strong><br>Role: {{ $account['role_label'] }}<br>Waktu: {{ $account['changed_at'] }}</p>
                        <p>Jika perubahan ini bukan dilakukan oleh Anda, segera hubungi Administrator atau gunakan fitur Lupa Password.</p>
                        <p>Sistem Absensi</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>