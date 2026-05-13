<?php
// ============================================================
//  models/MoodLog.php
//  Model untuk tabel mood_logs (log mood & gejala harian)
// ============================================================

class MoodLog
{
    /**
     * Ambil semua log mood user dalam satu bulan
     * 
     * @param int    $userId ID user
     * @param string $year   Tahun (Y)
     * @param string $month  Bulan (m)
     * @return array
     */
    public static function getByUserAndMonth(int $userId, string $year, string $month): array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id, user_id, log_date, mood, symptoms, notes, created_at
                 FROM mood_logs
                 WHERE user_id = :user_id
                   AND YEAR(log_date)  = :year
                   AND MONTH(log_date) = :month
                 ORDER BY log_date ASC"
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':year'    => $year,
                ':month'   => $month,
            ]);
            $rows = $stmt->fetchAll();

            // Decode JSON symptoms untuk setiap row
            foreach ($rows as &$row) {
                $row['symptoms'] = json_decode($row['symptoms'] ?? '[]', true) ?? [];
            }

            return $rows;
        } catch (PDOException $e) {
            error_log('MoodLog::getByUserAndMonth error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ambil log mood hari ini milik user
     * 
     * @param int    $userId  ID user
     * @param string $date    Tanggal (Y-m-d), default hari ini
     * @return array|null
     */
    public static function getTodayLog(int $userId, string $date = ''): ?array
    {
        $date = $date ?: date('Y-m-d');

        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id, user_id, log_date, mood, symptoms, notes
                 FROM mood_logs
                 WHERE user_id = :user_id
                   AND log_date = :log_date
                 LIMIT 1"
            );
            $stmt->execute([
                ':user_id'  => $userId,
                ':log_date' => $date,
            ]);
            $row = $stmt->fetch();

            if ($row) {
                $row['symptoms'] = json_decode($row['symptoms'] ?? '[]', true) ?? [];
            }

            return $row ?: null;
        } catch (PDOException $e) {
            error_log('MoodLog::getTodayLog error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * INSERT atau UPDATE (upsert) log mood untuk tanggal tertentu
     * Karena ada UNIQUE KEY (user_id, log_date), gunakan ON DUPLICATE KEY UPDATE
     * 
     * @param int    $userId ID user
     * @param array  $data   Data log (log_date, mood, symptoms array, notes)
     * @return bool
     */
    public static function upsert(int $userId, array $data): bool
    {
        try {
            $db = getDB();

            // Encode symptoms array ke JSON
            $symptomsJson = json_encode($data['symptoms'] ?? [], JSON_UNESCAPED_UNICODE);

            $stmt = $db->prepare(
                "INSERT INTO mood_logs (user_id, log_date, mood, symptoms, notes)
                 VALUES (:user_id, :log_date, :mood, :symptoms, :notes)
                 ON DUPLICATE KEY UPDATE
                     mood     = VALUES(mood),
                     symptoms = VALUES(symptoms),
                     notes    = VALUES(notes)"
            );
            $stmt->execute([
                ':user_id'  => $userId,
                ':log_date' => $data['log_date'] ?? date('Y-m-d'),
                ':mood'     => $data['mood'] ?? null,
                ':symptoms' => $symptomsJson,
                ':notes'    => $data['notes'] ?? null,
            ]);

            return true;
        } catch (PDOException $e) {
            error_log('MoodLog::upsert error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Hitung statistik mood untuk N bulan terakhir
     * 
     * @param int $userId ID user
     * @param int $months Jumlah bulan
     * @return array Statistik mood dan gejala
     */
    public static function getStats(int $userId, int $months = 6): array
    {
        try {
            $db       = getDB();
            $fromDate = date('Y-m-d', strtotime("-{$months} months"));

            // Statistik per mood
            $stmtMood = $db->prepare(
                "SELECT mood, COUNT(*) as count
                 FROM mood_logs
                 WHERE user_id = :user_id
                   AND log_date >= :from_date
                   AND mood IS NOT NULL
                 GROUP BY mood
                 ORDER BY count DESC"
            );
            $stmtMood->execute([
                ':user_id'   => $userId,
                ':from_date' => $fromDate,
            ]);
            $moodStats = $stmtMood->fetchAll();

            // Ambil semua symptoms untuk dihitung frekuensinya
            $stmtSymptoms = $db->prepare(
                "SELECT symptoms
                 FROM mood_logs
                 WHERE user_id = :user_id
                   AND log_date >= :from_date
                   AND symptoms IS NOT NULL
                   AND symptoms != '[]'"
            );
            $stmtSymptoms->execute([
                ':user_id'   => $userId,
                ':from_date' => $fromDate,
            ]);

            // Hitung frekuensi setiap gejala dari JSON
            $symptomCount = [];
            while ($row = $stmtSymptoms->fetch()) {
                $symptoms = json_decode($row['symptoms'], true) ?? [];
                foreach ($symptoms as $symptom) {
                    if (!empty($symptom)) {
                        $symptomCount[$symptom] = ($symptomCount[$symptom] ?? 0) + 1;
                    }
                }
            }

            // Urutkan gejala dari paling sering
            arsort($symptomCount);
            $symptomStats = [];
            foreach ($symptomCount as $symptom => $count) {
                $symptomStats[] = ['symptom' => $symptom, 'count' => $count];
            }

            // Data mood per bulan
            $stmtMonthly = $db->prepare(
                "SELECT
                    DATE_FORMAT(log_date, '%Y-%m') as month,
                    DATE_FORMAT(log_date, '%b %Y') as month_label,
                    mood,
                    COUNT(*) as count
                 FROM mood_logs
                 WHERE user_id = :user_id
                   AND log_date >= :from_date
                   AND mood IS NOT NULL
                 GROUP BY month, mood
                 ORDER BY month ASC, count DESC"
            );
            $stmtMonthly->execute([
                ':user_id'   => $userId,
                ':from_date' => $fromDate,
            ]);

            return [
                'mood_stats'    => $moodStats,
                'symptom_stats' => $symptomStats,
                'monthly_data'  => $stmtMonthly->fetchAll(),
            ];
        } catch (PDOException $e) {
            error_log('MoodLog::getStats error: ' . $e->getMessage());
            return [
                'mood_stats'    => [],
                'symptom_stats' => [],
                'monthly_data'  => [],
            ];
        }
    }

    /**
     * Ambil log mood dalam rentang tanggal tertentu (untuk export)
     * 
     * @param int    $userId ID user
     * @param string $from   Tanggal mulai
     * @param string $to     Tanggal selesai
     * @return array
     */
    public static function getByDateRange(int $userId, string $from, string $to): array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id, log_date, mood, symptoms, notes
                 FROM mood_logs
                 WHERE user_id = :user_id
                   AND log_date BETWEEN :from AND :to
                 ORDER BY log_date ASC"
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':from'    => $from,
                ':to'      => $to,
            ]);
            $rows = $stmt->fetchAll();

            foreach ($rows as &$row) {
                $row['symptoms'] = json_decode($row['symptoms'] ?? '[]', true) ?? [];
            }

            return $rows;
        } catch (PDOException $e) {
            error_log('MoodLog::getByDateRange error: ' . $e->getMessage());
            return [];
        }
    }
}
