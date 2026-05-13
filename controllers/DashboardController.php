<?php
// ============================================================
//  controllers/DashboardController.php
//  Controller untuk halaman dashboard utama
// ============================================================

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Cycle.php';
require_once __DIR__ . '/../models/MoodLog.php';

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard
     * Berisi ringkasan siklus, estimasi, mood hari ini, dll
     */
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->currentUser();

        // Ambil data siklus terbaru
        $latestCycle = Cycle::getLatest($user['id']);

        // Hitung informasi siklus
        $cycleInfo = $this->calculateCycleInfo($latestCycle, $user);

        // Ambil log mood hari ini
        $todayMood = MoodLog::getTodayLog($user['id']);

        // Ambil log mood bulan ini
        $currentYear  = date('Y');
        $currentMonth = date('m');
        $moodLogs     = MoodLog::getByUserAndMonth($user['id'], $currentYear, $currentMonth);

        // Ambil semua siklus untuk kalender mini
        $allCycles = Cycle::getByUser($user['id']);

        // Ambil data user terbaru dari DB (sinkron dengan session)
        $userData = User::findById($user['id']);

        $flash = $this->getFlash();

        $this->view('dashboard/index', [
            'pageTitle'   => 'Dashboard',
            'user'        => $userData ?? $user,
            'cycleInfo'   => $cycleInfo,
            'todayMood'   => $todayMood,
            'moodLogs'    => $moodLogs,
            'allCycles'   => $allCycles,
            'latestCycle' => $latestCycle,
            'flash'       => $flash,
        ]);
    }

    // ================================================================
    //  KALKULASI SIKLUS
    // ================================================================

    /**
     * Hitung semua informasi siklus berdasarkan data terakhir
     * 
     * @param array|null $latestCycle Data siklus terakhir dari DB
     * @param array      $user        Data user (berisi cycle_length_avg)
     * @return array Informasi siklus terkalkulasi
     */
    private function calculateCycleInfo(?array $latestCycle, array $user): array
    {
        $cycleLength = (int) ($user['cycle_length_avg'] ?? 28);
        $today       = new DateTime();

        // Jika belum ada data siklus
        if (!$latestCycle) {
            return [
                'has_data'              => false,
                'cycle_day'             => null,
                'next_period_date'      => null,
                'ovulation_date'        => null,
                'fertile_start'         => null,
                'fertile_end'           => null,
                'days_until_next'       => null,
                'is_period'             => false,
                'cycle_length'          => $cycleLength,
                'phase'                 => 'unknown',
            ];
        }

        $startDate = new DateTime($latestCycle['start_date']);

        // Hitung hari ke berapa dalam siklus saat ini
        $cycleDay = (int) $startDate->diff($today)->days + 1;

        // Estimasi hari ovulasi = start_date + (cycle_length - 14)
        $ovulationDate = clone $startDate;
        $ovulationDate->modify('+' . ($cycleLength - 14) . ' days');

        // Estimasi masa subur = ovulasi - 5 hari sampai ovulasi + 1 hari
        $fertileStart = clone $ovulationDate;
        $fertileStart->modify('-5 days');

        $fertileEnd = clone $ovulationDate;
        $fertileEnd->modify('+1 day');

        // Estimasi haid berikutnya = start_date + cycle_length
        $nextPeriodDate = clone $startDate;
        $nextPeriodDate->modify('+' . $cycleLength . ' days');

        // Hitung berapa hari lagi haid berikutnya
        $daysUntilNext = (int) $today->diff($nextPeriodDate)->days;
        if ($today > $nextPeriodDate) {
            $daysUntilNext = -$daysUntilNext; // Sudah terlewat
        }

        // Cek apakah sedang dalam periode haid
        $periodLength = (int) ($user['period_length_avg'] ?? 5);
        $periodEnd    = clone $startDate;
        $periodEnd->modify('+' . ($periodLength - 1) . ' days');
        $isPeriod = ($today >= $startDate && $today <= $periodEnd);

        // Tentukan fase siklus
        $phase = $this->determineCyclePhase($cycleDay, $cycleLength, $periodLength);

        return [
            'has_data'              => true,
            'cycle_day'             => $cycleDay,
            'start_date'            => $startDate->format('Y-m-d'),
            'next_period_date'      => $nextPeriodDate->format('Y-m-d'),
            'next_period_formatted' => $nextPeriodDate->format('d M Y'),
            'ovulation_date'        => $ovulationDate->format('Y-m-d'),
            'ovulation_formatted'   => $ovulationDate->format('d M Y'),
            'fertile_start'         => $fertileStart->format('Y-m-d'),
            'fertile_end'           => $fertileEnd->format('Y-m-d'),
            'fertile_formatted'     => $fertileStart->format('d M') . ' – ' . $fertileEnd->format('d M Y'),
            'days_until_next'       => $daysUntilNext,
            'is_period'             => $isPeriod,
            'cycle_length'          => $cycleLength,
            'period_length'         => $periodLength,
            'phase'                 => $phase,
        ];
    }

    /**
     * Tentukan fase siklus berdasarkan hari ke berapa
     * 
     * @param int $cycleDay    Hari ke berapa dalam siklus
     * @param int $cycleLength Total panjang siklus
     * @param int $periodLength Durasi haid
     * @return string Nama fase
     */
    private function determineCyclePhase(int $cycleDay, int $cycleLength, int $periodLength): string
    {
        $ovulationDay   = $cycleLength - 14;
        $fertileStart   = $ovulationDay - 5;
        $fertileEnd     = $ovulationDay + 1;
        $lutealStart    = $fertileEnd + 1;

        if ($cycleDay <= $periodLength) {
            return 'menstruation';   // Fase menstruasi
        } elseif ($cycleDay <= $fertileStart) {
            return 'follicular';     // Fase folikular
        } elseif ($cycleDay <= $fertileEnd) {
            return 'fertile';        // Masa subur / ovulasi
        } else {
            return 'luteal';         // Fase luteal
        }
    }
}
