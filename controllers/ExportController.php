<?php
// ============================================================
//  controllers/ExportController.php
//  Controller untuk export laporan PDF
// ============================================================

require_once __DIR__ . '/../services/PdfService.php';

class ExportController extends Controller
{
    // FIX: type disesuaikan dengan yang dikirim view (cycle_history, mood_report, statistics_report)
    private const VALID_TYPES = ['cycle_history', 'mood_report', 'statistics_report'];

    /**
     * Tampilkan halaman pilih jenis export
     */
    public function index(): void
    {
        $this->requireAuth();
        $user  = $this->currentUser();
        $flash = $this->getFlash();

        $csrfToken = $this->generateCsrfToken();

        $this->view('export/index', [
            'pageTitle'  => 'Export Laporan',
            'user'       => $user,
            'csrf_token' => $csrfToken,
            'flash'      => $flash,
        ]);
    }

    /**
     * Generate dan download PDF berdasarkan tipe yang dipilih
     */
    public function download(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->setFlash('error', 'Permintaan tidak valid.');
            $this->redirect('/export');
        }

        $user     = $this->currentUser();
        $type     = $_POST['type']      ?? '';
        $dateFrom = $_POST['date_from'] ?? '';
        $dateTo   = $_POST['date_to']   ?? '';

        // Validasi tipe
        if (!in_array($type, self::VALID_TYPES, true)) {
            $this->setFlash('error', 'Tipe export tidak valid: ' . htmlspecialchars($type));
            $this->redirect('/export');
        }

        // Hitung jumlah bulan dari rentang tanggal
        $months = 3; // default
        if (!empty($dateFrom) && !empty($dateTo)) {
            $diff   = (new DateTime($dateTo))->diff(new DateTime($dateFrom));
            $months = max(1, (int) round(($diff->days ?: 1) / 30));
        }

        try {
            $pdfService = new PdfService();

            // FIX: mapping type dari view ke method PdfService
            switch ($type) {
                case 'cycle_history':
                    $pdfService->generatePeriodReport($user['id'], $months);
                    break;

                case 'mood_report':
                    $pdfService->generateMoodReport($user['id'], $months);
                    break;

                case 'statistics_report':
                    $pdfService->generateStatisticsReport($user['id']);
                    break;
            }

            Auth::logActivity($user['id'], 'Export PDF - ' . $type);

        } catch (Exception $e) {
            error_log('ExportController::download error: ' . $e->getMessage());
            $this->setFlash('error', 'Gagal membuat PDF. Pastikan library TCPDF tersedia di lib/tcpdf/.');
            $this->redirect('/export');
        }
    }
}
