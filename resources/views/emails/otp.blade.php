<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode OTP Login - Ruang Admin</title>
    <style>
        /* Reset & Base Styles */
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f0fdf4;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
            -text-size-adjust: 100%;
        }
        table {
            border-spacing: 0;
            border-collapse: collapse;
        }
        /* Layout Container */
        .email-wrapper {
            width: 100%;
            background-color: #f0fdf4;
            padding: 40px 0;
        }
        .email-content {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(4, 120, 87, 0.08), 0 8px 10px -6px rgba(4, 120, 87, 0.08);
            border: 1px solid #d1fae5;
        }
        /* Header Kelas Atas */
        .email-header {
            background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #047857 100%);
            color: #ffffff;
            text-align: center;
            padding: 40px 20px;
        }
        .brand-logo {
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #6ee7b7;
            margin-bottom: 8px;
        }
        .email-header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.5px;
            color: #ffffff;
        }
        /* Body Content */
        .email-body {
            padding: 40px 36px;
            color: #334155;
            line-height: 1.7;
            font-size: 15px;
        }
        .greeting {
            font-size: 18px;
            color: #0f172a;
            font-weight: 600;
            margin-bottom: 16px;
        }
        /* Kotak OTP High-End */
        .otp-container {
            text-align: center;
            margin: 35px 0;
        }
        .otp-box {
            display: inline-block;
            background: linear-gradient(180deg, #f7fee7 0%, #ecfdf5 100%);
            border: 2px solid #10b981;
            color: #064e3b;
            font-size: 40px;
            font-weight: 800;
            text-align: center;
            letter-spacing: 10px;
            padding: 18px 30px;
            border-radius: 12px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.02), 0 4px 12px rgba(16, 185, 129, 0.15);
        }
        /* Alert / Warning Box */
        .security-notice {
            background-color: #f8fafc;
            border-left: 4px solid #059669;
            padding: 14px 18px;
            border-radius: 0 8px 8px 0;
            font-size: 13px;
            color: #475569;
            margin: 30px 0;
        }
        /* Footer */
        .email-footer {
            background-color: #f8fafc;
            text-align: center;
            padding: 24px;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
        }
        .email-footer p {
            margin: 4px 0;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <table class="email-content" align="center" width="100%" cellpadding="0" cellspacing="0">
            <!-- Header -->
            <tr>
                <td class="email-header">
                    <div class="brand-logo">Ruang Admin Enterprise</div>
                    <h1>Autentikasi Keamanan</h1>
                </td>
            </tr>

            <!-- Body -->
            <tr>
                <td class="email-body">
                    <div class="greeting">Halo, {{ $name ?? 'Admin' }}</div>
                    <p>Kami mendeteksi adanya upaya masuk (login) ke dashboard manajemen <strong>RuangMagang</strong> menggunakan kredensial akun Anda.</p>
                    <p>Gunakan kode verifikasi satu kali (OTP) di bawah ini untuk mengonfirmasi identitas Anda:</p>
                    
                    <!-- Kotak OTP -->
                    <div class="otp-container">
                        <div class="otp-box">
                            {{ $otpCode }}
                        </div>
                    </div>

                    <div class="security-notice">
                        <strong>Catatan Keamanan:</strong> Kode ini bersifat rahasia dan hanya berlaku selama <strong>5 menit</strong>. Jangan pernah membagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari tim support.
                    </div>

                    <p style="color: #64748b; font-size: 13px; margin-top: 30px; margin-bottom: 0;">
                        Jika Anda merasa tidak melakukan permintaan login ini, abaikan email ini atau segera amankan akun Anda.
                    </p>
                </td>
            </tr>

            <!-- Footer -->
            <tr>
                <td class="email-footer">
                    <p>&copy; {{ date('Y') }} Ruang Admin Security System. All rights reserved.</p>
                    <p>Pesan otomatis dikirim oleh sistem backend RuangMagang.</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>