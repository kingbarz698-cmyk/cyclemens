<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/phpmailer/src/Exception.php';
require_once __DIR__ . '/lib/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/lib/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

$mail = new PHPMailer(true);

try {
    $mail->SMTPDebug  = SMTP::DEBUG_SERVER; // output detail koneksi
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USER;
    $mail->Password   = MAIL_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
    $mail->addAddress(MAIL_USER); // kirim ke diri sendiri

    $mail->isHTML(true);
    $mail->Subject = 'Test SMTP CycleJels';
    $mail->Body    = '<b>Test berhasil!</b>';

    $mail->send();
    echo '<p style="color:green">✅ Email berhasil dikirim! Cek inbox ' . MAIL_USER . '</p>';
} catch (Exception $e) {
    echo '<p style="color:red">❌ Gagal: ' . $mail->ErrorInfo . '</p>';
}