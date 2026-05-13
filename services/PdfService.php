<?php
// ============================================================
//  services/PdfService.php
//  Service generate laporan PDF menggunakan TCPDF
// ============================================================

require_once __DIR__ . '/../lib/tcpdf/tcpdf.php';
require_once __DIR__ . '/../models/Cycle.php';
require_once __DIR__ . '/../models/MoodLog.php';
require_once __DIR__ . '/../models/User.php';

class PdfService
{
    private const PRIMARY_COLOR = [152, 65, 94];
    private const LIGHT_COLOR   = [253, 245, 248];
    private const TEXT_COLOR    = [45,  27,  37];
    private const MUTED_COLOR   = [107, 76,  88];

    public function generatePeriodReport(int $userId, int $months = 3): void
    {
        $user   = User::findById($userId);
        $from   = date('Y-m-d', strtotime("-{$months} months"));
        $to     = date('Y-m-d');
        $cycles = Cycle::getByDateRange($userId, $from, $to);

        // FIX: APP_NAME tanpa emoji agar tidak jadi "?"
        $appName = defined('APP_NAME') ? preg_replace('/[^\x00-\x7F]/u', '', APP_NAME) : "CycleJels";

        $pdf = $this->createPdf("Laporan Siklus Menstruasi - " . $appName);
        $this->addHeader($pdf, 'Laporan Siklus Menstruasi', $user['name'] ?? '-', $months, $appName);

        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetFillColor(...self::PRIMARY_COLOR);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetDrawColor(...self::PRIMARY_COLOR);
        $pdf->SetLineWidth(0.3);

        $pdf->Cell(45, 10, 'Tanggal Mulai',  1, 0, 'C', true);
        $pdf->Cell(45, 10, 'Tanggal Selesai',1, 0, 'C', true);
        $pdf->Cell(30, 10, 'Durasi',          1, 0, 'C', true);
        $pdf->Cell(35, 10, 'Jarak Siklus',   1, 0, 'C', true);
        $pdf->Cell(0,  10, 'Catatan',         1, 1, 'C', true);

        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(...self::TEXT_COLOR);

        $fill = false;
        foreach ($cycles as $cycle) {
            $startFmt = date('d M Y', strtotime($cycle['start_date']));
            $endFmt   = $cycle['end_date'] ? date('d M Y', strtotime($cycle['end_date'])) : '-';
            $duration = $cycle['end_date']
                ? (date_diff(new DateTime($cycle['start_date']), new DateTime($cycle['end_date']))->days + 1) . ' hari'
                : '-';
            $cycleLen = $cycle['cycle_length'] ? $cycle['cycle_length'] . ' hari' : '-';
            $notes    = $cycle['notes'] ? substr($cycle['notes'], 0, 50) : '-';

            $pdf->SetFillColor($fill ? 253 : 255, $fill ? 245 : 255, $fill ? 248 : 255);
            $pdf->Cell(45, 8, $startFmt, 1, 0, 'C', $fill);
            $pdf->Cell(45, 8, $endFmt,   1, 0, 'C', $fill);
            $pdf->Cell(30, 8, $duration, 1, 0, 'C', $fill);
            $pdf->Cell(35, 8, $cycleLen, 1, 0, 'C', $fill);
            $pdf->Cell(0,  8, $notes,    1, 1, 'L', $fill);
            $fill = !$fill;
        }

        if (empty($cycles)) {
            $pdf->SetFont('helvetica', 'I', 10);
            $pdf->Cell(0, 8, 'Belum ada data siklus dalam periode ini.', 1, 1, 'C');
        }

        $pdf->Ln(8);
        $this->addSummaryBox($pdf, $cycles, $user);

        // FIX: addFooter SEBELUM output, bukan setelah
        $this->addFooter($pdf, $appName);
        $this->outputPdf($pdf, 'laporan-siklus-' . date('Ymd') . '.pdf');
    }

    public function generateStatisticsReport(int $userId): void
    {
        $user       = User::findById($userId);
        $cycleStats = Cycle::calcStats($userId, 6);
        $moodStats  = MoodLog::getStats($userId, 6);

        $appName = defined('APP_NAME') ? preg_replace('/[^\x00-\x7F]/u', '', APP_NAME) : "CycleJels";

        $pdf = $this->createPdf("Laporan Statistik - " . $appName);
        $this->addHeader($pdf, 'Laporan Statistik Siklus', $user['name'] ?? '-', 6, $appName);

        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(...self::PRIMARY_COLOR);
        $pdf->Cell(0, 8, 'Statistik Siklus (6 Bulan Terakhir)', 0, 1);
        $pdf->SetTextColor(...self::TEXT_COLOR);
        $pdf->Ln(2);

        $statsData = [
            ['Rata-rata Panjang Siklus', $cycleStats['avg_cycle_length'] ? round($cycleStats['avg_cycle_length']) . ' hari' : '-'],
            ['Siklus Terpendek',         $cycleStats['min_cycle_length'] ? $cycleStats['min_cycle_length'] . ' hari' : '-'],
            ['Siklus Terpanjang',        $cycleStats['max_cycle_length'] ? $cycleStats['max_cycle_length'] . ' hari' : '-'],
            ['Rata-rata Durasi Haid',    $cycleStats['avg_period_length'] ? round($cycleStats['avg_period_length']) . ' hari' : '-'],
            ['Total Siklus Tercatat',    ($cycleStats['total_cycles'] ?? 0) . ' siklus'],
        ];

        $pdf->SetFont('helvetica', '', 10);
        foreach ($statsData as [$label, $value]) {
            $pdf->SetFillColor(...self::LIGHT_COLOR);
            $pdf->Cell(100, 8, $label, 1, 0, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->Cell(0, 8, $value, 1, 1, 'C', true);
        }

        $pdf->Ln(8);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(...self::PRIMARY_COLOR);
        $pdf->Cell(0, 8, 'Statistik Mood', 0, 1);
        $pdf->SetTextColor(...self::TEXT_COLOR);
        $pdf->Ln(2);

        $moodLabels = ['happy'=>'Bahagia','calm'=>'Tenang','sad'=>'Sedih','tired'=>'Lelah','angry'=>'Marah'];

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(...self::PRIMARY_COLOR);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(80, 8, 'Mood', 1, 0, 'C', true);
        $pdf->Cell(0,  8, 'Jumlah Hari', 1, 1, 'C', true);

        if (empty($moodStats['mood_stats'])) {
            $pdf->SetFont('helvetica', 'I', 10);
            $pdf->SetTextColor(...self::TEXT_COLOR);
            $pdf->Cell(0, 8, 'Belum ada data mood.', 1, 1, 'C');
        } else {
            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(...self::TEXT_COLOR);
            $fill = false;
            foreach ($moodStats['mood_stats'] as $stat) {
                $pdf->SetFillColor($fill ? 253 : 255, $fill ? 245 : 255, $fill ? 248 : 255);
                $pdf->Cell(80, 7, $moodLabels[$stat['mood']] ?? $stat['mood'], 1, 0, 'L', $fill);
                $pdf->Cell(0,  7, $stat['count'] . ' hari', 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        }

        if (!empty($moodStats['symptom_stats'])) {
            $pdf->Ln(8);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->SetTextColor(...self::PRIMARY_COLOR);
            $pdf->Cell(0, 8, 'Gejala Paling Sering', 0, 1);
            $pdf->SetTextColor(...self::TEXT_COLOR);
            $pdf->Ln(2);

            $symptomLabels = [
                'cramps'=>'Kram','headache'=>'Sakit Kepala','bloating'=>'Kembung',
                'fatigue'=>'Kelelahan','breast_tenderness'=>'Nyeri Payudara',
                'nausea'=>'Mual','acne'=>'Jerawat','backpain'=>'Nyeri Punggung',
                'insomnia'=>'Insomnia','mood_swings'=>'Perubahan Mood',
            ];

            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(...self::PRIMARY_COLOR);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(80, 8, 'Gejala', 1, 0, 'C', true);
            $pdf->Cell(0,  8, 'Frekuensi', 1, 1, 'C', true);

            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(...self::TEXT_COLOR);
            $fill = false;
            foreach (array_slice($moodStats['symptom_stats'], 0, 5) as $stat) {
                $label = $symptomLabels[$stat['symptom']] ?? ucfirst(str_replace('_', ' ', $stat['symptom']));
                $pdf->SetFillColor($fill ? 253 : 255, $fill ? 245 : 255, $fill ? 248 : 255);
                $pdf->Cell(80, 7, $label, 1, 0, 'L', $fill);
                $pdf->Cell(0,  7, $stat['count'] . 'x', 1, 1, 'C', $fill);
                $fill = !$fill;
            }
        }

        $this->addFooter($pdf, $appName);
        $this->outputPdf($pdf, 'laporan-statistik-' . date('Ymd') . '.pdf');
    }

    public function generateMoodReport(int $userId, int $months = 3): void
    {
        $user  = User::findById($userId);
        $from  = date('Y-m-d', strtotime("-{$months} months"));
        $to    = date('Y-m-d');
        $logs  = MoodLog::getByDateRange($userId, $from, $to);

        // FIX: Hapus emoji dari label — menyebabkan tanda "?" di PDF
        $moodLabels = [
            'happy' => 'Bahagia',
            'calm'  => 'Tenang',
            'sad'   => 'Sedih',
            'tired' => 'Lelah',
            'angry' => 'Marah',
        ];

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

        $appName = defined('APP_NAME') ? preg_replace('/[^\x00-\x7F]/u', '', APP_NAME) : "CycleJels";

        $pdf = $this->createPdf("Laporan Mood - " . $appName);
        $this->addHeader($pdf, 'Laporan Mood & Gejala', $user['name'] ?? '-', $months, $appName);

        // Header tabel
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(...self::PRIMARY_COLOR);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(35, 9, 'Tanggal', 1, 0, 'C', true);
        $pdf->Cell(35, 9, 'Mood',    1, 0, 'C', true);
        $pdf->Cell(65, 9, 'Gejala', 1, 0, 'C', true);
        $pdf->Cell(0,  9, 'Catatan', 1, 1, 'C', true);

        // Isi tabel
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetTextColor(...self::TEXT_COLOR);
        $fill = false;

        foreach ($logs as $log) {
            $dateStr  = date('d M Y', strtotime($log['log_date']));
            $moodStr  = $log['mood'] ? ($moodLabels[$log['mood']] ?? $log['mood']) : '-';
            $syms     = is_array($log['symptoms']) ? $log['symptoms'] : [];
            $symStr   = !empty($syms)
                ? implode(', ', array_map(fn($s) => $symptomLabels[$s] ?? ucfirst(str_replace('_',' ',$s)), $syms))
                : '-';
            $notes    = $log['notes'] ? substr($log['notes'], 0, 60) : '-';

            $pdf->SetFillColor($fill ? 253 : 255, $fill ? 245 : 255, $fill ? 248 : 255);
            $pdf->Cell(35, 7, $dateStr, 1, 0, 'C', $fill);
            $pdf->Cell(35, 7, $moodStr, 1, 0, 'C', $fill);
            $pdf->Cell(65, 7, $symStr,  1, 0, 'L', $fill);
            $pdf->Cell(0,  7, $notes,   1, 1, 'L', $fill);
            $fill = !$fill;
        }

        if (empty($logs)) {
            $pdf->SetFont('helvetica', 'I', 10);
            $pdf->Cell(0, 8, 'Belum ada data mood dalam periode ini.', 1, 1, 'C');
        }

        $this->addFooter($pdf, $appName);
        $this->outputPdf($pdf, 'laporan-mood-' . date('Ymd') . '.pdf');
    }

    // ================================================================
    //  PRIVATE HELPERS
    // ================================================================

    private function createPdf(string $title): TCPDF
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(defined('APP_NAME') ? APP_NAME : "CycleJels");
        $pdf->SetAuthor(defined('APP_NAME')  ? APP_NAME : "CycleJels");
        $pdf->SetTitle($title);
        $pdf->SetSubject($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        // FIX: bottom margin lebih besar (20mm) agar footer tidak tumpang tindih konten
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 25);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', '', 10);
        return $pdf;
    }

    private function addHeader(TCPDF $pdf, string $reportTitle, string $userName, int $months, string $appName): void
    {
        // Background header
        $pdf->SetFillColor(...self::PRIMARY_COLOR);
        $pdf->Rect(0, 0, 210, 45, 'F');

        // FIX: Nama aplikasi tanpa emoji — pakai teks saja
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetXY(15, 8);
        $pdf->Cell(0, 10, $appName, 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 13);
        $pdf->SetXY(15, 20);
        $pdf->Cell(0, 8, $reportTitle, 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetXY(15, 32);
        $pdf->Cell(90, 5, 'Nama: ' . $userName, 0, 0);
        $pdf->Cell(0,  5, 'Dicetak: ' . date('d M Y, H:i'), 0, 1, 'R');

        $pdf->Ln(10);
        $pdf->SetTextColor(...self::TEXT_COLOR);

        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->SetTextColor(...self::MUTED_COLOR);
        $fromDate = date('d M Y', strtotime("-{$months} months"));
        $toDate   = date('d M Y');
        $pdf->Cell(0, 6, "Periode: {$fromDate} s.d. {$toDate}", 0, 1, 'R');
        $pdf->Ln(4);
        $pdf->SetTextColor(...self::TEXT_COLOR);
    }

    private function addSummaryBox(TCPDF $pdf, array $cycles, array $user): void
    {
        if (empty($cycles)) return;

        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(...self::PRIMARY_COLOR);
        $pdf->Cell(0, 8, 'Ringkasan', 0, 1);
        $pdf->SetTextColor(...self::TEXT_COLOR);

        $cycleLengths = array_filter(array_column($cycles, 'cycle_length'));
        $durations    = [];
        foreach ($cycles as $c) {
            if ($c['end_date']) {
                $durations[] = date_diff(new DateTime($c['start_date']), new DateTime($c['end_date']))->days + 1;
            }
        }

        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetFillColor(...self::LIGHT_COLOR);

        $items = [
            ['Total Siklus Tercatat',    count($cycles)],
            ['Rata-rata Jarak Siklus',   $cycleLengths ? round(array_sum($cycleLengths)/count($cycleLengths)) . ' hari' : '-'],
            ['Rata-rata Durasi Haid',    $durations    ? round(array_sum($durations)/count($durations)) . ' hari' : '-'],
            ['Estimasi Panjang Siklus',  ($user['cycle_length_avg'] ?? 28) . ' hari'],
        ];
        foreach ($items as [$label, $value]) {
            $pdf->Cell(100, 7, $label,         0, 0, 'L', true);
            $pdf->Cell(0,   7, (string)$value, 0, 1, 'L', false);
        }
    }

    /**
     * FIX: Footer ditulis di halaman terakhir saja, dengan posisi Y yang fixed
     * sehingga tidak membuat halaman baru
     */
    private function addFooter(TCPDF $pdf, string $appName): void
    {
        $pageCount = $pdf->getNumPages();
        for ($i = 1; $i <= $pageCount; $i++) {
            $pdf->setPage($i);
            // FIX: gunakan SetXY absolut bukan SetY(-15) agar tidak overflow ke halaman baru
            $pdf->SetXY(15, 282); // 297mm (A4) - 15mm margin bawah
            $pdf->SetFont('helvetica', 'I', 8);
            $pdf->SetTextColor(...self::MUTED_COLOR);
            // FIX: nama app + info di kiri, nomor halaman di kanan — SATU baris
            $pdf->Cell(130, 5, $appName . " - Laporan digenerate otomatis", 0, 0, 'L');
            $pdf->Cell(0,   5, 'Halaman ' . $i . ' dari ' . $pageCount, 0, 0, 'R');
        }
    }

    private function outputPdf(TCPDF $pdf, string $filename): void
    {
        if (ob_get_length()) ob_end_clean();
        $pdf->Output($filename, 'D');
        exit;
    }
}
