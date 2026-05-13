<?php
// ============================================================
//  controllers/StatisticsController.php
//  FIX: pass variabel sesuai yang digunakan view statistics/index.php
// ============================================================

require_once __DIR__ . '/../models/Cycle.php';
require_once __DIR__ . '/../models/MoodLog.php';

class StatisticsController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->currentUser();

        $months = (int) ($this->get('months') ?: 6);
        if (!in_array($months, [3, 6, 12], true)) $months = 6;

        $cycleStats = Cycle::calcStats($user['id'], $months);
        $moodStats  = MoodLog::getStats($user['id'], $months);

        // -------------------------------------------------------
        // FIX: Siapkan variabel yang digunakan view secara langsung
        // -------------------------------------------------------

        // Statistik siklus
        $avgCycleLength  = $cycleStats['avg_cycle_length']  ? (int) round($cycleStats['avg_cycle_length'])  : ($user['cycle_length_avg']  ?? 28);
        $avgPeriodLength = $cycleStats['avg_period_length'] ? (int) round($cycleStats['avg_period_length']) : ($user['period_length_avg'] ?? 5);
        $shortestCycle   = $cycleStats['min_cycle_length']  ? (int) $cycleStats['min_cycle_length']  : $avgCycleLength;
        $longestCycle    = $cycleStats['max_cycle_length']  ? (int) $cycleStats['max_cycle_length']  : $avgCycleLength;

        // Mood distribution (key => count, lalu hitung persen)
        $moodDistribution = [];
        $totalMoodDays    = 0;
        foreach ($moodStats['mood_stats'] ?? [] as $stat) {
            $totalMoodDays += (int) $stat['count'];
        }
        foreach ($moodStats['mood_stats'] ?? [] as $stat) {
            $pct = $totalMoodDays > 0 ? round(($stat['count'] / $totalMoodDays) * 100) : 0;
            $moodDistribution[$stat['mood']] = $pct;
        }

        // Top symptoms dengan nama & persen
        $symptomLabels = [
            'cramps'            => 'Kram',
            'headache'          => 'Sakit Kepala',
            'acne'              => 'Jerawat',
            'backpain'          => 'Nyeri Punggung',
            'nausea'            => 'Mual',
            'craving'           => 'Ngidam',
            'bloating'          => 'Kembung',
            'breast_tenderness' => 'Payudara Sensitif',
            'fatigue'           => 'Kelelahan',
            'insomnia'          => 'Insomnia',
            'mood_swings'       => 'Mood Swings',
        ];
        $maxSymptom = !empty($moodStats['symptom_stats']) ? ($moodStats['symptom_stats'][0]['count'] ?? 1) : 1;
        $topSymptoms = [];
        foreach (array_slice($moodStats['symptom_stats'] ?? [], 0, 5) as $stat) {
            $pct = $maxSymptom > 0 ? round(($stat['count'] / $maxSymptom) * 100) : 0;
            $topSymptoms[] = [
                'name'    => $symptomLabels[$stat['symptom']] ?? ucfirst(str_replace('_', ' ', $stat['symptom'])),
                'percent' => $pct,
                'count'   => $stat['count'],
            ];
        }

        // Monthly data untuk line chart
        $monthlyData = [];
        foreach ($cycleStats['monthly_data'] ?? [] as $row) {
            $monthlyData[] = [
                'month'  => $row['month_label'] ?? $row['month'],
                'length' => (int) ($row['cycle_length'] ?? 0),
            ];
        }

        // Monthly mood average (score mood: happy=9, calm=7, tired=5, sad=3, angry=1)
        $moodScore = ['happy' => 9, 'calm' => 7, 'tired' => 5, 'sad' => 3, 'angry' => 1];
        $monthlyMoodRaw = [];
        foreach ($moodStats['monthly_data'] ?? [] as $row) {
            $m     = $row['month_label'] ?? $row['month'];
            $score = $moodScore[$row['mood']] ?? 5;
            if (!isset($monthlyMoodRaw[$m])) $monthlyMoodRaw[$m] = ['total' => 0, 'n' => 0];
            $monthlyMoodRaw[$m]['total'] += $score * $row['count'];
            $monthlyMoodRaw[$m]['n']     += $row['count'];
        }
        $monthlyMoodAvg = [];
        foreach ($monthlyMoodRaw as $month => $d) {
            $monthlyMoodAvg[] = ['month' => $month, 'score' => $d['n'] > 0 ? round($d['total'] / $d['n'], 1) : 5.0];
        }

        $this->view('statistics/index', [
            'pageTitle'       => 'Statistik',
            'user'            => $user,
            // FIX: variabel sesuai nama yang digunakan view
            'avgCycleLength'  => $avgCycleLength,
            'avgPeriodLength' => $avgPeriodLength,
            'shortestCycle'   => $shortestCycle,
            'longestCycle'    => $longestCycle,
            'moodDistribution'=> $moodDistribution,
            'topSymptoms'     => $topSymptoms,
            'monthlyData'     => $monthlyData,
            'monthlyMoodAvg'  => $monthlyMoodAvg,
            'months'          => $months,
            // Raw juga disertakan untuk kompatibilitas
            'cycleStats'      => $cycleStats,
            'moodStats'       => $moodStats,
        ]);
    }
}
