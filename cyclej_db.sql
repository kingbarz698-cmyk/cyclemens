-- ============================================================
--  cyclej_db.sql
--  Database lengkap untuk aplikasi menstruasi "Cycle'J"
--  Engine : InnoDB | Charset : utf8mb4
--  Dibuat : 2026
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET foreign_key_checks = 0;
SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ------------------------------------------------------------
-- Buat & pilih database
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `cyclej_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `cyclej_db`;


-- ============================================================
-- 1. TABEL: users
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id`                 INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(100)     NOT NULL,
    `email`              VARCHAR(150)     NOT NULL,
    `password`           VARCHAR(255)     NOT NULL COMMENT 'bcrypt hash',
    `avatar`             VARCHAR(255)     DEFAULT NULL COMMENT 'path relatif ke assets/uploads/avatars/',
    `date_of_birth`      DATE             DEFAULT NULL,
    `cycle_length_avg`   TINYINT UNSIGNED DEFAULT 28 COMMENT 'estimasi panjang siklus dalam hari',
    `period_length_avg`  TINYINT UNSIGNED DEFAULT 5  COMMENT 'estimasi durasi haid dalam hari',
    `created_at`         TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         TIMESTAMP        NULL     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Data akun pengguna';


-- ============================================================
-- 2. TABEL: cycles  (data siklus haid)
-- ============================================================
CREATE TABLE IF NOT EXISTS `cycles` (
    `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED  NOT NULL,
    `start_date`   DATE          NOT NULL COMMENT 'hari pertama haid',
    `end_date`     DATE          DEFAULT NULL COMMENT 'hari terakhir haid, boleh null saat pertama input',
    `cycle_length` TINYINT       DEFAULT NULL COMMENT 'jarak dari siklus sebelumnya, dihitung otomatis',
    `notes`        TEXT          DEFAULT NULL,
    `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_cycles_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX `idx_cycles_user_id`    (`user_id`),
    INDEX `idx_cycles_start_date` (`user_id`, `start_date`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Riwayat siklus menstruasi per pengguna';


-- ============================================================
-- 3. TABEL: mood_logs  (log mood & gejala harian)
-- ============================================================
CREATE TABLE IF NOT EXISTS `mood_logs` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED  NOT NULL,
    `log_date`   DATE          NOT NULL,
    `mood`       ENUM('happy','calm','sad','tired','angry') DEFAULT NULL,
    `symptoms`   JSON          DEFAULT NULL COMMENT 'contoh: ["cramps","headache","bloating"]',
    `notes`      TEXT          DEFAULT NULL,
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_mood_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,

    -- Batasi 1 log per hari per user
    UNIQUE KEY `uq_mood_daily` (`user_id`, `log_date`),
    INDEX `idx_mood_user_date` (`user_id`, `log_date`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Log mood dan gejala harian pengguna';


-- ============================================================
-- 4. TABEL: password_resets
-- ============================================================
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED  NOT NULL,
    `token`      VARCHAR(64)   NOT NULL COMMENT 'bin2hex(random_bytes(32))',
    `expires_at` DATETIME      NOT NULL COMMENT 'berlaku 1 jam sejak dibuat',
    `used`       TINYINT(1)    NOT NULL DEFAULT 0 COMMENT '0=belum dipakai, 1=sudah dipakai',
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_pwreset_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,

    UNIQUE KEY `uq_pwreset_token` (`token`),
    INDEX `idx_pwreset_user_id` (`user_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Token reset password (kadaluarsa 1 jam)';


-- ============================================================
-- 5. TABEL: activity_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED  NOT NULL,
    `activity`   VARCHAR(100)  NOT NULL COMMENT 'contoh: Login, Export PDF - period',
    `device`     VARCHAR(100)  DEFAULT NULL COMMENT 'info browser + OS dari User-Agent',
    `ip_address` VARCHAR(45)   DEFAULT NULL COMMENT 'IPv4 atau IPv6',
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_actlog_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX `idx_actlog_user_date` (`user_id`, `created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Riwayat aktivitas pengguna untuk ditampilkan di profil';


-- ============================================================
-- RE-ENABLE FOREIGN KEY CHECKS
-- ============================================================
SET foreign_key_checks = 1;


-- ============================================================
-- DUMMY DATA
-- ============================================================

-- ------------------------------------------------------------
-- 1 User: Sarah
--    email    : sarah@email.com
--    password : password123  →  bcrypt hash ($2y$10$...)
-- ------------------------------------------------------------
INSERT INTO `users`
    (`id`, `name`, `email`, `password`, `date_of_birth`, `cycle_length_avg`, `period_length_avg`, `created_at`)
VALUES (
    1,
    'Sarah Amelia',
    'sarah@email.com',
    -- Hash bcrypt cost-10 untuk "password123"
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '1999-03-15',
    28,
    5,
    '2025-11-01 08:00:00'
);


-- ------------------------------------------------------------
-- 6 bulan data cycles  (Nov 2025 – Apr 2026)
-- cycle_length = jarak dari start_date siklus sebelumnya
-- Durasi haid 4–6 hari, jarak siklus 26–30 hari (realistis)
-- ------------------------------------------------------------
INSERT INTO `cycles`
    (`id`, `user_id`, `start_date`, `end_date`, `cycle_length`, `notes`, `created_at`)
VALUES
    -- Siklus 1 – November 2025 (siklus pertama, cycle_length NULL)
    (1, 1, '2025-11-03', '2025-11-07', NULL,
     'Siklus pertama dicatat di aplikasi.', '2025-11-03 07:30:00'),

    -- Siklus 2 – Desember 2025 (28 hari setelah 3 Nov)
    (2, 1, '2025-12-01', '2025-12-05', 28,
     'Kram ringan di hari pertama.', '2025-12-01 08:15:00'),

    -- Siklus 3 – Januari 2026 (27 hari setelah 1 Des)
    (3, 1, '2025-12-28', '2026-01-02', 27,
     'Haid lebih awal 2 hari dari biasanya.', '2025-12-28 09:00:00'),

    -- Siklus 4 – Februari 2026 (30 hari setelah 28 Des)
    (4, 1, '2026-01-27', '2026-02-01', 30,
     NULL, '2026-01-27 07:45:00'),

    -- Siklus 5 – Maret 2026 (28 hari setelah 27 Jan)
    (5, 1, '2026-02-24', '2026-03-01', 28,
     'Lebih banyak kram dari biasanya, minum pereda nyeri.', '2026-02-24 08:30:00'),

    -- Siklus 6 – April 2026 (29 hari setelah 24 Feb)
    (6, 1, '2026-03-25', '2026-03-30', 29,
     NULL, '2026-03-25 08:00:00');


-- ------------------------------------------------------------
-- 14 hari mood_logs terakhir  (27 Apr – 10 Mei 2026)
-- symptoms disimpan sebagai JSON array
-- ------------------------------------------------------------
INSERT INTO `mood_logs`
    (`user_id`, `log_date`, `mood`, `symptoms`, `notes`, `created_at`)
VALUES
    (1, '2026-04-27', 'tired',
     '["cramps","bloating","lower_back_pain"]',
     'Hari pertama siklus, sangat lelah dan kram.', '2026-04-27 20:00:00'),

    (1, '2026-04-28', 'sad',
     '["cramps","headache"]',
     'Kram masih terasa, sedikit pusing.', '2026-04-28 21:00:00'),

    (1, '2026-04-29', 'tired',
     '["bloating","fatigue"]',
     'Mulai membaik, tapi masih kembung.', '2026-04-29 20:30:00'),

    (1, '2026-04-30', 'calm',
     '["spotting"]',
     'Haid hampir selesai.', '2026-04-30 19:45:00'),

    (1, '2026-05-01', 'happy',
     '[]',
     'Haid selesai, mood membaik!', '2026-05-01 20:00:00'),

    (1, '2026-05-02', 'happy',
     '["breast_tenderness"]',
     NULL, '2026-05-02 21:15:00'),

    (1, '2026-05-03', 'calm',
     '[]',
     'Hari yang produktif.', '2026-05-03 20:00:00'),

    (1, '2026-05-04', 'happy',
     '[]',
     'Olahraga pagi, tubuh segar.', '2026-05-04 21:00:00'),

    (1, '2026-05-05', 'calm',
     '["mild_cramps"]',
     NULL, '2026-05-05 20:30:00'),

    (1, '2026-05-06', 'angry',
     '["headache","mood_swings"]',
     'Kurang tidur kemarin, mudah irritable.', '2026-05-06 21:00:00'),

    (1, '2026-05-07', 'tired',
     '["fatigue","bloating"]',
     'Banyak pekerjaan, sangat capek.', '2026-05-07 22:00:00'),

    (1, '2026-05-08', 'calm',
     '[]',
     'Tidur cukup, badan lebih enteng.', '2026-05-08 20:00:00'),

    (1, '2026-05-09', 'happy',
     '[]',
     'Jalan-jalan sore, mood bagus.', '2026-05-09 20:45:00'),

    (1, '2026-05-10', 'calm',
     '["mild_cramps"]',
     'Mendekati masa subur, sedikit kram.', '2026-05-10 19:30:00');


-- ------------------------------------------------------------
-- 5 activity_logs contoh
-- ------------------------------------------------------------
INSERT INTO `activity_logs`
    (`user_id`, `activity`, `device`, `ip_address`, `created_at`)
VALUES
    (1, 'Registrasi akun',
     'Chrome 124 / Windows 11',
     '127.0.0.1',
     '2025-11-01 08:00:00'),

    (1, 'Login',
     'Chrome 124 / Windows 11',
     '127.0.0.1',
     '2025-11-01 08:05:00'),

    (1, 'Input siklus pertama',
     'Chrome 124 / Windows 11',
     '127.0.0.1',
     '2025-11-03 07:30:00'),

    (1, 'Export PDF - statistics',
     'Firefox 126 / Android 14',
     '192.168.1.10',
     '2026-03-01 14:22:00'),

    (1, 'Login',
     'Safari / iOS 17',
     '192.168.1.15',
     '2026-05-10 07:00:00');


-- ============================================================
-- SELESAI
-- ============================================================
-- Import ke phpMyAdmin:
--   1. Buka phpMyAdmin → tab "Import"
--   2. Pilih file ini → klik "Go"
-- Atau via CLI:
--   mysql -u root -p < cyclej_db.sql
-- ============================================================
