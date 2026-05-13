<?php
// ============================================================
//  index.php — Entry point tunggal CycleJels
//  Semua request diarahkan ke sini oleh .htaccess
// ============================================================

// ---- Config & DB ----
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// ---- Core classes ----
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/Router.php';

// ---- Session yang aman ----
ini_set('session.use_strict_mode',  1);
ini_set('session.cookie_httponly',  1);
ini_set('session.cookie_samesite', 'Lax');
// Di production HTTPS aktifkan baris ini:
// ini_set('session.cookie_secure', 1);

session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Error display ----
if (defined('DEBUG_MODE') && DEBUG_MODE) {
    ini_set('display_errors',         1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ---- Dispatch ----
$router = new Router();
$router->dispatch();
