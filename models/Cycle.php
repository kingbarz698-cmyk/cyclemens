<?php
// ============================================================
//  models/Cycle.php
//  Model untuk tabel cycles (data siklus menstruasi)
// ============================================================

class Cycle
{
    /**
     * Ambil semua siklus milik user, diurutkan dari terbaru
     * 
     * @param int $userId ID user
     * @return array
     */
    public static function getByUser(int $userId): array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id, user_id, start_date, end_date, cycle_length, notes, created_at
                 FROM cycles
                 WHERE user_id = :user_id
                 ORDER BY start_date DESC"
            );
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Cycle::getByUser error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ambil siklus terakhir (terbaru) milik user
     * 
     * @param int $userId ID user
     * @return array|null
     */
    public static function getLatest(int $userId): ?array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id, user_id, start_date, end_date, cycle_length, notes
                 FROM cycles
                 WHERE user_id = :user_id
                 ORDER BY start_date DESC
                 LIMIT 1"
            );
            $stmt->execute([':user_id' => $userId]);
            $cycle = $stmt->fetch();
            return $cycle ?: null;
        } catch (PDOException $e) {
            error_log('Cycle::getLatest error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Ambil siklus dalam rentang bulan tertentu
     * 
     * @param int    $userId ID user
     * @param string $from   Tanggal mulai (Y-m-d)
     * @param string $to     Tanggal selesai (Y-m-d)
     * @return array
     */
    public static function getByDateRange(int $userId, string $from, string $to): array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id, user_id, start_date, end_date, cycle_length, notes, created_at
                 FROM cycles
                 WHERE user_id = :user_id
                   AND start_date BETWEEN :from AND :to
                 ORDER BY start_date ASC"
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':from'    => $from,
                ':to'      => $to,
            ]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Cycle::getByDateRange error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Simpan siklus baru
     * Otomatis hitung cycle_length dari siklus sebelumnya
     * 
     * @param int   $userId ID user
     * @param array $data   Data siklus (start_date, end_date, notes)
     * @return int|null ID siklus baru atau null jika gagal
     */
    public static function store(int $userId, array $data): ?int
    {
        try {
            $db = getDB();

            // Hitung cycle_length dari siklus sebelumnya
            $cycleLength = null;
            $prevCycle   = self::getLatest($userId);

            if ($prevCycle) {
                $prevDate = new DateTime($prevCycle['start_date']);
                $newDate  = new DateTime($data['start_date']);
                $diff     = $prevDate->diff($newDate);
                $cycleLength = $diff->days;
            }

            $stmt = $db->prepare(
                "INSERT INTO cycles (user_id, start_date, end_date, cycle_length, notes)
                 VALUES (:user_id, :start_date, :end_date, :cycle_length, :notes)"
            );
            $stmt->execute([
                ':user_id'      => $userId,
                ':start_date'   => $data['start_date'],
                ':end_date'     => $data['end_date'] ?? null,
                ':cycle_length' => $cycleLength,
                ':notes'        => $data['notes'] ?? null,
            ]);

            $newId = (int) $db->lastInsertId();

            // Update rata-rata panjang siklus di tabel users
            self::updateUserAvg($userId);

            return $newId;
        } catch (PDOException $e) {
            error_log('Cycle::store error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update data siklus yang sudah ada
     * 
     * @param int   $id     ID siklus
     * @param int   $userId ID user (untuk verifikasi kepemilikan)
     * @param array $data   Data yang diupdate (end_date, notes)
     * @return bool
     */
    public static function update(int $id, int $userId, array $data): bool
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "UPDATE cycles
                 SET end_date = :end_date,
                     notes    = :notes
                 WHERE id = :id AND user_id = :user_id"
            );
            $stmt->execute([
                ':end_date' => $data['end_date'] ?? null,
                ':notes'    => $data['notes'] ?? null,
                ':id'       => $id,
                ':user_id'  => $userId,
            ]);

            // Update rata-rata setelah edit
            self::updateUserAvg($userId);

            return $stmt->rowCount() >= 0;
        } catch (PDOException $e) {
            error_log('Cycle::update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Hapus data siklus
     * 
     * @param int $id     ID siklus
     * @param int $userId ID user (verifikasi kepemilikan)
     * @return bool
     */
    public static function delete(int $id, int $userId): bool
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "DELETE FROM cycles WHERE id = :id AND user_id = :user_id"
            );
            $stmt->execute([
                ':id'      => $id,
                ':user_id' => $userId,
            ]);

            // Update rata-rata setelah hapus
            self::updateUserAvg($userId);

            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('Cycle::delete error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Hitung statistik siklus untuk N bulan terakhir
     * 
     * @param int $userId ID user
     * @param int $months Jumlah bulan yang dihitung
     * @return array Statistik siklus
     */
    public static function calcStats(int $userId, int $months = 6): array
    {
        try {
            $db       = getDB();
            $fromDate = date('Y-m-d', strtotime("-{$months} months"));

            $stmt = $db->prepare(
                "SELECT
                    COUNT(*) as total_cycles,
                    AVG(cycle_length) as avg_cycle_length,
                    MIN(cycle_length) as min_cycle_length,
                    MAX(cycle_length) as max_cycle_length,
                    AVG(DATEDIFF(end_date, start_date) + 1) as avg_period_length,
                    MIN(DATEDIFF(end_date, start_date) + 1) as min_period_length,
                    MAX(DATEDIFF(end_date, start_date) + 1) as max_period_length
                 FROM cycles
                 WHERE user_id = :user_id
                   AND start_date >= :from_date
                   AND cycle_length IS NOT NULL"
            );
            $stmt->execute([
                ':user_id'   => $userId,
                ':from_date' => $fromDate,
            ]);

            $stats = $stmt->fetch();

            // Data per bulan untuk chart
            $stmtMonthly = $db->prepare(
                "SELECT
                    DATE_FORMAT(start_date, '%Y-%m') as month,
                    DATE_FORMAT(start_date, '%b %Y') as month_label,
                    cycle_length,
                    DATEDIFF(COALESCE(end_date, start_date), start_date) + 1 as period_duration
                 FROM cycles
                 WHERE user_id = :user_id
                   AND start_date >= :from_date
                 ORDER BY start_date ASC"
            );
            $stmtMonthly->execute([
                ':user_id'   => $userId,
                ':from_date' => $fromDate,
            ]);

            $stats['monthly_data'] = $stmtMonthly->fetchAll();

            return $stats;
        } catch (PDOException $e) {
            error_log('Cycle::calcStats error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Update rata-rata panjang siklus dan durasi haid di tabel users
     * Dipanggil setelah ada perubahan data siklus
     * 
     * @param int $userId ID user
     */
    private static function updateUserAvg(int $userId): void
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "UPDATE users
                 SET cycle_length_avg = (
                     SELECT ROUND(AVG(cycle_length))
                     FROM cycles
                     WHERE user_id = :user_id1
                       AND cycle_length IS NOT NULL
                 ),
                 period_length_avg = (
                     SELECT ROUND(AVG(DATEDIFF(end_date, start_date) + 1))
                     FROM cycles
                     WHERE user_id = :user_id2
                       AND end_date IS NOT NULL
                 )
                 WHERE id = :user_id3"
            );
            $stmt->execute([
                ':user_id1' => $userId,
                ':user_id2' => $userId,
                ':user_id3' => $userId,
            ]);
        } catch (PDOException $e) {
            error_log('Cycle::updateUserAvg error: ' . $e->getMessage());
        }
    }
}
