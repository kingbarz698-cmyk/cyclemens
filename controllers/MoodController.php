<?php
// ============================================================
//  controllers/MoodController.php
//  Controller untuk log mood dan gejala harian
// ============================================================

require_once __DIR__ . '/../models/MoodLog.php';

class MoodController extends Controller
{
    // Daftar mood yang valid
    private const VALID_MOODS = ['happy', 'calm', 'sad', 'tired', 'angry'];

    // Daftar gejala yang valid
    private const VALID_SYMPTOMS = [
        'cramps', 'headache', 'bloating', 'fatigue', 'breast_tenderness',
        'spotting', 'mood_swings', 'lower_back_pain', 'nausea', 'acne',
        'insomnia', 'mild_cramps', 'heavy_flow', 'light_flow',
    ];

    /**
     * Tampilkan halaman log mood
     */
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->currentUser();

        $year  = (int) ($this->get('year')  ?: date('Y'));
        $month = (int) ($this->get('month') ?: date('m'));

        // Validasi
        if ($month < 1 || $month > 12) $month = (int) date('m');
        if ($year < 2000 || $year > 2100) $year = (int) date('Y');

        // Ambil log mood bulan ini
        $moodLogs = MoodLog::getByUserAndMonth($user['id'], $year, $month);

        // Ambil log hari ini jika ada
        $todayLog = MoodLog::getTodayLog($user['id']);

        // Konversi ke format berindeks tanggal
        $logByDate = [];
        foreach ($moodLogs as $log) {
            $logByDate[$log['log_date']] = $log;
        }

        $csrfToken = $this->generateCsrfToken();
        $flash     = $this->getFlash();

        $this->view('mood/index', [
            'pageTitle'    => 'Log Mood',
            'user'         => $user,
            'moodLogs'     => $moodLogs,
            'logByDate'    => $logByDate,
            'todayLog'     => $todayLog,
            'year'         => $year,
            'month'        => $month,
            'validMoods'   => self::VALID_MOODS,
            'validSymptoms'=> self::VALID_SYMPTOMS,
            'csrf_token'   => $csrfToken,
            'flash'        => $flash,
        ]);
    }

    /**
     * Simpan atau update log mood hari ini (upsert)
     * Return JSON
     */
    public function save(): void
    {
        $this->requireAuth();

        if (!$this->validateCsrf()) {
            $this->json(['success' => false, 'message' => 'Permintaan tidak valid.'], 403);
        }

        $user     = $this->currentUser();
        $logDate  = $_POST['log_date'] ?? date('Y-m-d');
        $mood     = $_POST['mood'] ?? null;
        $symptoms = $_POST['symptoms'] ?? [];
        $notes    = trim($_POST['notes'] ?? '');

        // Validasi tanggal
        if (!$this->isValidDate($logDate)) {
            $this->json(['success' => false, 'message' => 'Format tanggal tidak valid.'], 422);
        }

        // Tidak boleh log untuk tanggal di masa depan
        if ($logDate > date('Y-m-d')) {
            $this->json(['success' => false, 'message' => 'Tidak bisa log mood untuk tanggal yang akan datang.'], 422);
        }

        // Validasi mood
        if ($mood !== null && !in_array($mood, self::VALID_MOODS, true)) {
            $this->json(['success' => false, 'message' => 'Pilihan mood tidak valid.'], 422);
        }

        // Validasi dan filter symptoms
        if (!is_array($symptoms)) {
            $symptoms = [];
        }
        $filteredSymptoms = array_filter(
            $symptoms,
            fn($s) => in_array($s, self::VALID_SYMPTOMS, true)
        );
        $filteredSymptoms = array_values($filteredSymptoms); // Re-index

        try {
            $result = MoodLog::upsert($user['id'], [
                'log_date' => $logDate,
                'mood'     => $mood ?: null,
                'symptoms' => $filteredSymptoms,
                'notes'    => htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'),
            ]);

            if (!$result) {
                throw new Exception('Gagal menyimpan log mood.');
            }

            Auth::logActivity($user['id'], 'Simpan mood: ' . ($mood ?? 'tidak dipilih'));

            // Kembalikan data yang disimpan
            $savedLog = MoodLog::getTodayLog($user['id'], $logDate);

            $this->json([
                'success' => true,
                'message' => 'Log mood berhasil disimpan.',
                'data'    => $savedLog,
            ]);
        } catch (Exception $e) {
            error_log('MoodController::save error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Gagal menyimpan data. Silakan coba lagi.'], 500);
        }
    }

    /**
     * Validasi format tanggal Y-m-d
     */
    private function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }
}
