<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<title>Akun perusahaan Anda sudah aktif</title>
<style>
    @media only screen and (max-width: 480px) {
        .px { padding-left: 26px !important; padding-right: 26px !important; }
        .title { font-size: 30px !important; }
    }
</style>
</head>
<body style="margin: 0; padding: 0; background-color: #EEF1EF; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif; color: #14251D;">

<div style="display: none; max-height: 0; overflow: hidden;">Akun perusahaan Anda sudah aktif.</div>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #EEF1EF;">
<tr>
<td align="center" style="padding: 40px 12px;">

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 580px; background-color: #FFFFFF;">

<!-- Header -->
<tr>
    <td class="px" bgcolor="#0D3B2B" style="padding: 32px 52px 44px;">
        <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 16px; color: #FFFFFF;">{{ $brandName }}</div>
        <h1 class="title" style="margin: 52px 0 0; font-family: Georgia, 'Times New Roman', serif; font-weight: normal; font-size: 38px; line-height: 1.25; color: #FFFFFF;">Akun perusahaan Anda<br>sudah aktif</h1>
    </td>
</tr>

<!-- Isi -->
<tr>
    <td class="px" style="padding: 40px 52px 44px;">
        <p style="margin: 0 0 14px; font-size: 15px;">Halo <strong>{{ $perusahaan->nama ?? 'Mitra Perusahaan' }}</strong>,</p>
        <p style="margin: 0 0 30px; font-size: 15px; line-height: 1.8; color: #43544B;">Pendaftaran Anda telah kami verifikasi dan disetujui. Mulai sekarang, Anda dapat mengelola profil perusahaan dan membuka lowongan magang.</p>

        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-top: 1px solid #DDE4E0; border-bottom: 1px solid #DDE4E0;">
            <tr>
                <td valign="top" style="padding: 18px 12px 18px 0;">
                    <div style="font-size: 12px; color: #728279; margin-bottom: 6px;">Perusahaan</div>
                    <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 18px; word-break: break-word;">{{ $perusahaan->nama ?? '-' }}</div>
                </td>
                <td valign="top" align="right" width="30%" style="padding: 18px 0;">
                    <div style="font-size: 12px; color: #728279; margin-bottom: 6px;">Status</div>
                    <div style="font-family: Georgia, 'Times New Roman', serif; font-size: 18px; color: #146C47;">Aktif</div>
                </td>
            </tr>
        </table>

        <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin-top: 32px;">
            <tr>
                <td bgcolor="#0D3B2B" style="border-radius: 6px;">
                    <a href="{{ $loginUrl }}" target="_blank" style="display: inline-block; padding: 16px 34px; font-size: 14px; font-weight: 600; color: #FFFFFF; text-decoration: none;">Masuk ke akun perusahaan</a>
                </td>
            </tr>
        </table>

        <p style="margin: 24px 0 0; font-size: 12px; line-height: 1.8; color: #728279;">
            Atau buka tautan ini:<br>
            <a href="{{ $loginUrl }}" style="color: #146C47; word-break: break-all;">{{ $loginUrl }}</a>
        </p>
    </td>
</tr>

<!-- Footer -->
<tr>
    <td class="px" style="padding: 22px 52px; background-color: #F7F9F8; font-size: 12px; color: #728279;">
        &copy; {{ date('Y') }} {{ $brandName }}. Pesan ini dikirim otomatis.
    </td>
</tr>

</table>

</td>
</tr>
</table>
</body>
</html>