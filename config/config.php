<?php
// ============================================================
//  config/config.php — Konfigurasi utama CycleJels
// ============================================================

// Informasi Aplikasi
define('APP_NAME',    "CycleJels");
define('APP_URL',     'http://localhost/cycle-j');   // Sesuaikan base path XAMPP
define('APP_VERSION', '1.0.0');

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'cyclej_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Konfigurasi Email (SMTP Gmail)
define('MAIL_HOST',      'smtp.gmail.com');
define('MAIL_PORT',      587);
define('MAIL_USER',      'barzw421@gmail.com');        // Ganti dengan email Anda
define('MAIL_PASS',      'xdbmnancsrdbuzui');     // App password Gmail
define('MAIL_FROM_NAME', "CycleJels");

// Session
define('SESSION_NAME', 'cyclej_session');

// Token reset password (1 jam)
define('TOKEN_EXPIRY', 3600);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Mode debug — set FALSE di production
define('DEBUG_MODE', true);

// Path avatar upload
define('AVATAR_PATH', __DIR__ . '/../assets/uploads/avatars/');
define('AVATAR_URL',  APP_URL . '/assets/uploads/avatars/');
