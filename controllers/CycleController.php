<?php
// ============================================================
//  controllers/CycleController.php
//  Controller untuk manajemen data siklus menstruasi
// ============================================================

require_once __DIR__ . '/../models/Cycle.php';
require_once __DIR__ . '/../models/MoodLog.php';

class CycleController extends Controller
{
    /**
     * Tampilkan halaman kalender siklus
     */
    public function calendar(): void
    {
        $this->requireAuth();
        $user = $this->currentUser();

        $year  = (int) ($this->get('year')  ?: date('Y'));
        $month = (int) ($this->get('month') ?: date('m'));

        if ($month < 1 || $month > 12) $month = (int) date('m');
        if ($year < 2000 || $year > 2100) $year = (int) date('Y');

        $allCycles = Cycle::getByUser($user['id']);
        $moodLogs  = MoodLog::getByUserAndMonth($user['id'], $year, $month);

        $moodByDate = [];
        foreach ($moodLogs as $log) {
            $moodByDate[$log['log_date']] = $log;
        }

        $cycleMap = $this->buildCycleMap($allCycles, $year, $month, $user);

        $flash = $this->getFlash();

        $this->view('calendar/index', [
            'pageTitle'    => 'Kalender Siklus',
            'user'         => $user,
            'cycles'       => $allCycles,       // FIX: view pakai $cycles
            'allCycles'    => $allCycles,
            'moodByDate'   => $moodByDate,
            'cycleMap'     => $cycleMap,
            'calendarData' => $cycleMap,         // FIX: view juga pakai $calendarData
            'currentYear'  => $year,             // FIX: view pakai $currentYear
            'currentMonth' => $month,            // FIX: view pakai $currentMonth
            'year'         => $year,
            'month'        => $month,
            'flash'        => $flash,
        ]);
    }

    /**
     * Simpan siklus baru (POST) — return JSON
     */
    public function store(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->json(['success' => false, 'message' => 'Permintaan tidak valid.'], 403);
        }

        $user      = $this->currentUser();
        $startDate = $_POST['start_date'] ?? '';
        $endDate   = $_POST['end_date']   ?? null;
        $notes     = trim($_POST['notes'] ?? '');

        if (empty($startDate) || !$this->isValidDate($startDate)) {
            $this->json(['success' => false, 'message' => 'Tanggal mulai tidak valid.'], 422);
        }

        if (!empty($endDate) && !$this->isValidDate($endDate)) {
            $this->json(['success' => false, 'message' => 'Tanggal selesai tidak valid.'], 422);
        }

        if (!empty($endDate) && $endDate < $startDate) {
            $this->json(['success' => false, 'message' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.'], 422);
        }

        $existing = $this->findCycleByDate($user['id'], $startDate);
        if ($existing) {
            $this->json(['success' => false, 'message' => 'Sudah ada data siklus untuk tanggal tersebut.'], 422);
        }

        try {
            $id = Cycle::store($user['id'], [
                'start_date' => $startDate,
                'end_date'   => $endDate ?: null,
                'notes'      => htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'),
            ]);

            if (!$id) throw new Exception('Gagal menyimpan data siklus.');

            Auth::logActivity($user['id'], 'Input siklus baru: ' . $startDate);

            $this->json([
                'success' => true,
                'message' => 'Data siklus berhasil disimpan.',
                'data'    => ['id' => $id],
            ]);
        } catch (Exception $e) {
            error_log('CycleController::store error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Gagal menyimpan data. Silakan coba lagi.'], 500);
        }
    }

    /**
     * Update data siklus (POST) — return JSON
     */
    public function update(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->json(['success' => false, 'message' => 'Permintaan tidak valid.'], 403);
        }

        $user    = $this->currentUser();
        $id      = (int) ($_POST['id']       ?? 0);
        $endDate = $_POST['end_date']         ?? null;
        $notes   = trim($_POST['notes']      ?? '');

        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'ID siklus tidak valid.'], 422);
        }

        if (!empty($endDate) && !$this->isValidDate($endDate)) {
            $this->json(['success' => false, 'message' => 'Format tanggal selesai tidak valid.'], 422);
        }

        try {
            $result = Cycle::update($id, $user['id'], [
                'end_date' => $endDate ?: null,
                'notes'    => htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'),
            ]);

            if ($result === false) throw new Exception('Gagal mengupdate data siklus.');

            Auth::logActivity($user['id'], 'Update siklus ID: ' . $id);

            $this->json(['success' => true, 'message' => 'Data siklus berhasil diperbarui.']);
        } catch (Exception $e) {
            error_log('CycleController::update error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Gagal memperbarui data. Silakan coba lagi.'], 500);
        }
    }

    /**
     * Hapus data siklus (POST) — return JSON
     */
    public function delete(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->json(['success' => false, 'message' => 'Permintaan tidak valid.'], 403);
        }

        $user = $this->currentUser();
        $id   = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'ID siklus tidak valid.'], 422);
        }

        try {
            $result = Cycle::delete($id, $user['id']);

            if (!$result) {
                $this->json(['success' => false, 'message' => 'Data tidak ditemukan atau tidak bisa dihapus.'], 404);
            }

            Auth::logActivity($user['id'], 'Hapus siklus ID: ' . $id);

            $this->json(['success' => true, 'message' => 'Data siklus berhasil dihapus.']);
        } catch (Exception $e) {
            error_log('CycleController::delete error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Gagal menghapus data. Silakan coba lagi.'], 500);
        }
    }

    // ================================================================
    //  HELPER
    // ================================================================

    private function buildCycleMap(array $cycles, int $year, int $month, array $user): array
    {
        $cycleMap    = [];
        $cycleLength = (int) ($user['cycle_length_avg'] ?? 28);
        $periodLen   = (int) ($user['period_length_avg'] ?? 5);

        foreach ($cycles as $cycle) {
            $start = new DateTime($cycle['start_date']);
            $end   = $cycle['end_date']
                   ? new DateTime($cycle['end_date'])
                   : (clone $start)->modify('+' . ($periodLen - 1) . ' days');

            $current = clone $start;
            while ($current <= $end) {
                $dateStr = $current->format('Y-m-d');
                $cycleMap[$dateStr] = ['type' => 'period', 'cycle_id' => $cycle['id']];
                $current->modify('+1 day');
            }

            $ovulationDate = clone $start;
            $ovulationDate->modify('+' . ($cycleLength - 14) . ' days');

            $fertileStart = clone $ovulationDate;
            $fertileStart->modify('-5 days');
            $fertileEnd = clone $ovulationDate;
            $fertileEnd->modify('+1 day');

            $current = clone $fertileStart;
            while ($current <= $fertileEnd) {
                $dateStr = $current->format('Y-m-d');
                if (!isset($cycleMap[$dateStr])) {
                    $cycleMap[$dateStr] = ['type' => 'fertile', 'cycle_id' => $cycle['id']];
                }
                $current->modify('+1 day');
            }

            $ovDateStr = $ovulationDate->format('Y-m-d');
            if (!isset($cycleMap[$ovDateStr]) || $cycleMap[$ovDateStr]['type'] === 'fertile') {
                $cycleMap[$ovDateStr] = ['type' => 'ovulation', 'cycle_id' => $cycle['id']];
            }
        }

        if (!empty($cycles)) {
            $latestCycle    = $cycles[0];
            $nextPeriodDate = (new DateTime($latestCycle['start_date']))->modify('+' . $cycleLength . ' days');

            for ($i = 0; $i < $periodLen; $i++) {
                $dateStr = (clone $nextPeriodDate)->modify("+{$i} days")->format('Y-m-d');
                if (!isset($cycleMap[$dateStr])) {
                    $cycleMap[$dateStr] = ['type' => 'predicted'];
                }
            }
        }

        return $cycleMap;
    }

    private function findCycleByDate(int $userId, string $date): ?array
    {
        try {
            $db   = getDB();
            $stmt = $db->prepare(
                "SELECT id FROM cycles
                 WHERE user_id = :user_id AND start_date = :start_date
                 LIMIT 1"
            );
            $stmt->execute([':user_id' => $userId, ':start_date' => $date]);
            $result = $stmt->fetch();
            return $result ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
