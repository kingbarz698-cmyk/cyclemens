<?php
// ============================================================
//  config/database.php — Koneksi PDO singleton
// ============================================================

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST
             . ';dbname=' . DB_NAME
             . ';charset=utf8mb4';

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

            // Samakan timezone MySQL dengan PHP (Asia/Jakarta = UTC+7)
            // Supaya NOW(), expires_at, dan created_at semua pakai WIB
            $pdo->exec("SET time_zone = '+07:00'");

        } catch (PDOException $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                die('Koneksi database gagal: ' . $e->getMessage());
            } else {
                die('Terjadi kesalahan pada server. Silakan coba lagi nanti.');
            }
        }
    }

    return $pdo;
}