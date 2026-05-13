<?php
// ============================================================
//  services/MailService.php
//  Service pengiriman email menggunakan PHPMailer
//  Letakkan library PHPMailer di lib/phpmailer/
// ============================================================

// Load PHPMailer dari folder lib (tanpa Composer)
require_once __DIR__ . '/../lib/phpmailer/src/Exception.php';
require_once __DIR__ . '/../lib/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../lib/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

class MailService
{
    /** @var PHPMailer Instance PHPMailer */
    private PHPMailer $mailer;

    public function __construct()
    {
        $this->mailer = new PHPMailer(true);
        $this->configure();
    }

    /**
     * Konfigurasi SMTP untuk PHPMailer
     */
    private function configure(): void
    {
        $this->mailer->isSMTP();
        $this->mailer->Host       = MAIL_HOST;
        $this->mailer->SMTPAuth   = true;
        $this->mailer->Username   = MAIL_USER;
        $this->mailer->Password   = MAIL_PASS;
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->Port       = MAIL_PORT;
        $this->mailer->CharSet    = 'UTF-8';
        $this->mailer->setFrom(MAIL_USER, MAIL_FROM_NAME);
    }

    /**
     * Kirim email link reset password
     * 
     * @param string $email    Email tujuan
     * @param string $name     Nama penerima
     * @param string $resetUrl URL reset password dengan token
     * @return bool
     * @throws MailException
     */
    public function sendResetLink(string $email, string $name, string $resetUrl): bool
    {
        $this->mailer->clearAddresses();
        $this->mailer->addAddress($email, $name);
        $this->mailer->isHTML(true);
        $this->mailer->Subject = "Reset Password – CycleJels";
        $this->mailer->Body    = $this->templateResetLink($name, $resetUrl);
        $this->mailer->AltBody = "Halo {$name},\n\nKlik link berikut untuk mereset password Anda:\n{$resetUrl}\n\nLink berlaku selama 1 jam.\n\nSalam,\nTim CycleJels";

        return $this->mailer->send();
    }

    /**
     * Kirim email sambutan untuk pengguna baru
     * 
     * @param string $email Email tujuan
     * @param string $name  Nama penerima
     * @return bool
     * @throws MailException
     */
    public function sendWelcome(string $email, string $name): bool
    {
        $this->mailer->clearAddresses();
        $this->mailer->addAddress($email, $name);
        $this->mailer->isHTML(true);
        $this->mailer->Subject = "Selamat Datang di CycleJels! 🌸";
        $this->mailer->Body    = $this->templateWelcome($name);
        $this->mailer->AltBody = "Halo {$name},\n\nSelamat datang di CycleJels! Akun Anda telah berhasil dibuat.\n\nMulai perjalanan menuju pemahaman siklus yang lebih baik bersama kami.\n\nSalam,\nTim CycleJels";

        return $this->mailer->send();
    }

    // ================================================================
    //  TEMPLATE EMAIL HTML
    // ================================================================

    /**
     * Template email reset password
     */
    private function templateResetLink(string $name, string $resetUrl): string
    {
        $appName  = APP_NAME;
        $appColor = '#98415e';

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password – {$appName}</title>
</head>
<body style="margin:0;padding:0;background:#f9f0f4;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f9f0f4;padding:40px 20px;">
  <tr>
    <td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);">

        <!-- Header -->
        <tr>
          <td style="background:{$appColor};padding:32px 40px;text-align:center;">
            <h1 style="color:#ffffff;margin:0;font-size:28px;font-weight:700;letter-spacing:-0.5px">🌸 {$appName}</h1>
            <p style="color:rgba(255,255,255,0.85);margin:8px 0 0;font-size:14px;">Aplikasi Siklus Menstruasi</p>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:40px;">
            <h2 style="color:#2d1b25;font-size:22px;margin:0 0 16px;">Reset Password</h2>
            <p style="color:#6b4c58;font-size:16px;line-height:1.6;margin:0 0 16px;">
              Halo, <strong>{$name}</strong>!
            </p>
            <p style="color:#6b4c58;font-size:15px;line-height:1.6;margin:0 0 28px;">
              Kami menerima permintaan untuk mereset password akun CycleJels Anda. 
              Klik tombol di bawah ini untuk membuat password baru:
            </p>

            <!-- CTA Button -->
            <div style="text-align:center;margin:0 0 28px;">
              <a href="{$resetUrl}" 
                 style="display:inline-block;background:{$appColor};color:#ffffff;text-decoration:none;
                        padding:14px 36px;border-radius:50px;font-size:16px;font-weight:600;
                        letter-spacing:0.3px;box-shadow:0 4px 12px rgba(152,65,94,0.35);">
                Reset Password Saya
              </a>
            </div>

            <p style="color:#9c7080;font-size:13px;line-height:1.6;margin:0 0 8px;">
              ⏰ Link ini hanya berlaku selama <strong>1 jam</strong> sejak email ini dikirim.
            </p>
            <p style="color:#9c7080;font-size:13px;line-height:1.6;margin:0;">
              Jika Anda tidak merasa meminta reset password, abaikan email ini. 
              Akun Anda tetap aman.
            </p>

            <!-- Divider -->
            <hr style="border:none;border-top:1px solid #f0e0e8;margin:28px 0;">

            <p style="color:#c4a0b0;font-size:12px;line-height:1.6;margin:0;">
              Atau salin link ini ke browser Anda:<br>
              <a href="{$resetUrl}" style="color:{$appColor};word-break:break-all;">{$resetUrl}</a>
            </p>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background:#fdf5f8;padding:24px 40px;text-align:center;">
            <p style="color:#c4a0b0;font-size:13px;margin:0;">
              © 2026 {$appName} · Dibuat dengan 💗 untuk kesehatan wanita
            </p>
          </td>
        </tr>

      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
    }

    /**
     * Template email sambutan
     */
    private function templateWelcome(string $name): string
    {
        $appName  = APP_NAME;
        $appColor = '#98415e';
        $appUrl   = APP_URL;

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Selamat Datang – {$appName}</title>
</head>
<body style="margin:0;padding:0;background:#f9f0f4;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f9f0f4;padding:40px 20px;">
  <tr>
    <td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08);">

        <!-- Header -->
        <tr>
          <td style="background:{$appColor};padding:40px;text-align:center;">
            <div style="font-size:48px;margin-bottom:12px;">🌸</div>
            <h1 style="color:#ffffff;margin:0;font-size:28px;font-weight:700;">Selamat Datang!</h1>
            <p style="color:rgba(255,255,255,0.85);margin:8px 0 0;font-size:15px;">{$appName} siap menemani perjalananmu</p>
          </td>
        </tr>

        <!-- Body -->
        <tr>
          <td style="padding:40px;">
            <p style="color:#6b4c58;font-size:17px;line-height:1.6;margin:0 0 20px;">
              Halo, <strong>{$name}</strong>! 👋
            </p>
            <p style="color:#6b4c58;font-size:15px;line-height:1.7;margin:0 0 24px;">
              Akun CycleJels kamu telah berhasil dibuat. Sekarang kamu bisa mulai 
              memantau siklus menstruasimu, mencatat mood harian, dan mendapatkan 
              wawasan tentang kesehatan reproduksimu.
            </p>

            <!-- Features -->
            <div style="background:#fdf5f8;border-radius:12px;padding:24px;margin:0 0 28px;">
              <h3 style="color:{$appColor};font-size:16px;margin:0 0 16px;">✨ Apa yang bisa kamu lakukan:</h3>
              <p style="color:#6b4c58;font-size:14px;line-height:1.8;margin:0;">
                📅 <strong>Kalender Siklus</strong> – Catat dan pantau tanggal haidmu<br>
                😊 <strong>Log Mood</strong> – Rekam mood dan gejala setiap hari<br>
                📊 <strong>Statistik</strong> – Analisis pola siklus selama 6 bulan<br>
                📄 <strong>Export PDF</strong> – Unduh laporan untuk konsultasi dokter
              </p>
            </div>

            <div style="text-align:center;">
              <a href="{$appUrl}/dashboard"
                 style="display:inline-block;background:{$appColor};color:#ffffff;text-decoration:none;
                        padding:14px 40px;border-radius:50px;font-size:16px;font-weight:600;
                        box-shadow:0 4px 12px rgba(152,65,94,0.35);">
                Mulai Sekarang 🚀
              </a>
            </div>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background:#fdf5f8;padding:24px 40px;text-align:center;">
            <p style="color:#c4a0b0;font-size:13px;margin:0;">
              © 2026 {$appName} · Dibuat dengan 💗 untuk kesehatan wanita
            </p>
          </td>
        </tr>

      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
    }
}
