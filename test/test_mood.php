<?php
/**
 * test/test_mood.php
 * Testing manual untuk Mood Log — CycleJels
 * Jalankan: php test/test_mood.php  atau  http://localhost/cycle-j/test/test_mood.php
 */

define('ROOT', dirname(__DIR__));
require_once ROOT . '/config/config.php';
require_once ROOT . '/config/database.php';

$pass = 0; $fail = 0; $tests = [];

function test(string $n, bool $r, string $d = ''): void {
    global $pass, $fail, $tests;
    $r ? $pass++ : $fail++;
    $tests[] = ['name' => $n, 'ok' => $r, 'detail' => $d, 'icon' => $r ? '✅' : '❌'];
}
function dbQ(string $sql, array $p = []): PDOStatement {
    $s = getDB()->prepare($sql); $s->execute($p); return $s;
}

$sarah = dbQ("SELECT * FROM users WHERE email = 'sarah@email.com'")->fetch(PDO::FETCH_ASSOC);
if (!$sarah) { echo "❌ FATAL: Import cyclej_db.sql dulu.\n"; exit(1); }
$uid = $sarah['id'];

// Tanggal test (gunakan tanggal lama agar tidak konflik dengan data real)
$testDate = '2020-01-15';
dbQ("DELETE FROM mood_logs WHERE user_id = ? AND log_date = ?", [$uid, $testDate]);

// ═══════════════════════════════════════════════
// TEST 1: Insert mood log baru
// ═══════════════════════════════════════════════
$symptoms = ['cramps', 'headache', 'bloating'];
try {
    dbQ(
        "INSERT INTO mood_logs (user_id, log_date, mood, symptoms, notes) VALUES (?, ?, ?, ?, ?)",
        [$uid, $testDate, 'tired', json_encode($symptoms), 'Test log otomatis']
    );
    $log = dbQ("SELECT * FROM mood_logs WHERE user_id = ? AND log_date = ?", [$uid, $testDate])->fetch(PDO::FETCH_ASSOC);
    test('Insert mood log berhasil', !empty($log['id']), "ID: " . ($log['id'] ?? '-'));
    test('Mood tersimpan benar', $log['mood'] === 'tired', "mood: {$log['mood']}");
    test('Catatan tersimpan benar', $log['notes'] === 'Test log otomatis', $log['notes']);
} catch (Exception $e) {
    test('Insert mood log berhasil', false, $e->getMessage());
}

// ═══════════════════════════════════════════════
// TEST 2: Symptoms tersimpan sebagai JSON valid
// ═══════════════════════════════════════════════
$log = dbQ("SELECT * FROM mood_logs WHERE user_id = ? AND log_date = ?", [$uid, $testDate])->fetch(PDO::FETCH_ASSOC);
if ($log) {
    $decoded = json_decode($log['symptoms'], true);
    test('Symptoms tersimpan sebagai JSON valid', is_array($decoded), 'json_decode() → array');
    test('Symptoms berisi 3 item', count($decoded) === 3, 'Count: ' . count($decoded));
    test('Cramps ada di symptoms', in_array('cramps', $decoded), implode(', ', $decoded));
    test('Headache ada di symptoms', in_array('headache', $decoded), implode(', ', $decoded));
}

// ═══════════════════════════════════════════════
// TEST 3: Upsert — update jika sudah ada log hari ini
// ═══════════════════════════════════════════════
$newSymptoms = ['fatigue', 'nausea'];
try {
    // INSERT ... ON DUPLICATE KEY UPDATE (upsert)
    dbQ(
        "INSERT INTO mood_logs (user_id, log_date, mood, symptoms, notes)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE mood = VALUES(mood), symptoms = VALUES(symptoms), notes = VALUES(notes)",
        [$uid, $testDate, 'happy', json_encode($newSymptoms), 'Updated via upsert']
    );
    $updated = dbQ("SELECT * FROM mood_logs WHERE user_id = ? AND log_date = ?", [$uid, $testDate])->fetch(PDO::FETCH_ASSOC);
    test('Upsert berhasil (tidak insert duplikat)', $updated['mood'] === 'happy', "mood setelah upsert: {$updated['mood']}");
    $updDecoded = json_decode($updated['symptoms'], true);
    test('Symptoms terupdate setelah upsert', in_array('fatigue', $updDecoded), implode(', ', $updDecoded));
    test('Log hari yang sama tetap 1 baris', 
        dbQ("SELECT COUNT(*) FROM mood_logs WHERE user_id = ? AND log_date = ?", [$uid, $testDate])->fetchColumn() == 1,
        'Count = 1'
    );
} catch (Exception $e) {
    test('Upsert berhasil', false, $e->getMessage());
}

// ═══════════════════════════════════════════════
// TEST 4: Duplikat log hari yang sama ditolak (tanpa upsert)
// ═══════════════════════════════════════════════
try {
    dbQ(
        "INSERT INTO mood_logs (user_id, log_date, mood, symptoms, notes) VALUES (?, ?, ?, ?, ?)",
        [$uid, $testDate, 'angry', json_encode([]), 'Duplikat seharusnya gagal']
    );
    test('Duplikat log per hari ditolak', false, 'Seharusnya throw exception UNIQUE constraint');
} catch (PDOException $e) {
    test('Duplikat log per hari ditolak', str_contains($e->getMessage(), 'Duplicate'), 'SQLSTATE: ' . $e->getCode());
}

// ═══════════════════════════════════════════════
// TEST 5: Aggregasi mood bulanan
// ═══════════════════════════════════════════════
$moodStats = dbQ(
    "SELECT mood, COUNT(*) AS total
     FROM mood_logs
     WHERE user_id = ? AND mood IS NOT NULL
     GROUP BY mood ORDER BY total DESC",
    [$uid]
)->fetchAll(PDO::FETCH_ASSOC);

test('Aggregasi mood berhasil', !empty($moodStats), count($moodStats) . ' jenis mood ditemukan');
test('Kolom mood & total tersedia', isset($moodStats[0]['mood']) && isset($moodStats[0]['total']),
     $moodStats[0]['mood'] . ': ' . $moodStats[0]['total']);

// ═══════════════════════════════════════════════
// TEST 6: Aggregasi gejala dari JSON (MySQL JSON_CONTAINS)
// ═══════════════════════════════════════════════
try {
    $crampCount = dbQ(
        "SELECT COUNT(*) FROM mood_logs WHERE user_id = ? AND JSON_CONTAINS(symptoms, '\"cramps\"')",
        [$uid]
    )->fetchColumn();
    test('Aggregasi gejala dari JSON berhasil', $crampCount !== false, "Log dengan cramps: {$crampCount}");
    test('Cramps ada di minimal 1 log', (int)$crampCount >= 1, "Count: {$crampCount}");
} catch (Exception $e) {
    test('Aggregasi gejala JSON', false, 'MySQL JSON_CONTAINS error: ' . $e->getMessage());
}

// ═══════════════════════════════════════════════
// TEST 7: Log 14 hari terakhir tersedia (dummy data)
// ═══════════════════════════════════════════════
$last14 = dbQ(
    "SELECT COUNT(*) FROM mood_logs WHERE user_id = ? AND log_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)",
    [$uid]
)->fetchColumn();
test('Minimal 10 log dalam 14 hari terakhir (dummy data)', (int)$last14 >= 10, "Ditemukan: {$last14} log");

// ─── Cleanup ──────────────────────────────────────────────
dbQ("DELETE FROM mood_logs WHERE user_id = ? AND log_date = ?", [$uid, $testDate]);

// ─── Output ───────────────────────────────────────────────
$isCLI = PHP_SAPI === 'cli';
if ($isCLI) {
    echo "\n=== TEST MOOD — CycleJels ===\n\n";
    foreach ($tests as $t) {
        $d = $t['detail'] ? " ({$t['detail']})" : '';
        echo "{$t['icon']} " . ($t['ok'] ? '[PASS]' : '[FAIL]') . " {$t['name']}{$d}\n";
    }
    echo "\n─────────────────────────\n";
    echo "Hasil: {$pass} PASS, {$fail} FAIL\n";
    echo ($fail === 0) ? "🎉 Semua test lulus!\n\n" : "⚠️  {$fail} test gagal.\n\n";
} else {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Test Mood</title>
    <style>body{font-family:system-ui,sans-serif;max-width:700px;margin:2rem auto;padding:0 1rem;background:#fff8f8}h1{color:#98415e}
    .card{background:#fff;border-radius:12px;padding:.9rem;margin:.4rem 0;border:1px solid #efdfe1;display:flex;gap:.75rem}
    .pass{border-left:4px solid #16a34a}.fail{border-left:4px solid #dc2626}
    .lbl{font-weight:600;font-size:.9rem}.dtl{font-size:.8rem;color:#666;margin-top:.2rem}
    .sum{margin-top:1.5rem;padding:1rem;border-radius:12px;font-weight:700;text-align:center}
    .ok{background:#f0fdf4;color:#16a34a}.err{background:#fef2f2;color:#dc2626}</style></head><body>";
    echo "<h1>🌸 Test Mood — CycleJels</h1><p><b>" . ($pass+$fail) . "</b> test | <b style='color:#16a34a'>{$pass} PASS</b> | <b style='color:#dc2626'>{$fail} FAIL</b></p>";
    foreach ($tests as $t) {
        $cls = $t['ok'] ? 'pass' : 'fail';
        echo "<div class='card $cls'><span style='font-size:1.2rem'>{$t['icon']}</span><div><div class='lbl'>{$t['name']}</div>" . ($t['detail'] ? "<div class='dtl'>{$t['detail']}</div>" : '') . "</div></div>";
    }
    $sc = $fail === 0 ? 'ok' : 'err';
    $sm = $fail === 0 ? '🎉 Semua test lulus!' : "⚠️ {$fail} test gagal.";
    echo "<div class='sum $sc'>$sm</div><p style='color:#888;font-size:.8rem;margin-top:1rem'>⚠️ Hapus folder <code>test/</code> sebelum deploy.</p></body></html>";
}
