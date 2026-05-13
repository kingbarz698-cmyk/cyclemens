<?php
/**
 * test/test_cycle.php
 * Testing manual untuk Cycle & Kalkulasi Siklus — CycleJels
 * Jalankan: php test/test_cycle.php  atau  http://localhost/cycle-j/test/test_cycle.php
 */

define('ROOT', dirname(__DIR__));
require_once ROOT . '/config/config.php';
require_once ROOT . '/config/database.php';

$pass = 0; $fail = 0; $tests = [];

function test(string $name, bool $result, string $detail = ''): void {
    global $pass, $fail, $tests;
    $result ? $pass++ : $fail++;
    $tests[] = ['name' => $name, 'ok' => $result, 'detail' => $detail, 'icon' => $result ? '✅' : '❌'];
}

function dbQ(string $sql, array $p = []): PDOStatement {
    $s = getDB()->prepare($sql); $s->execute($p); return $s;
}

// ─── Helper kalkulasi siklus (mirror logika Controller) ───
function calcCycleDay(string $startDate): int {
    $start = new DateTime($startDate);
    $today = new DateTime('today');
    return (int)$start->diff($today)->days + 1;
}

function calcOvulation(string $startDate, int $cycleLength): DateTime {
    $d = new DateTime($startDate);
    $d->modify('+' . ($cycleLength - 14) . ' days');
    return $d;
}

function calcFertileWindow(DateTime $ovulation): array {
    $start = clone $ovulation; $start->modify('-5 days');
    $end   = clone $ovulation; $end->modify('+1 day');
    return ['start' => $start, 'end' => $end];
}

function calcNextPeriod(string $startDate, int $cycleLength): DateTime {
    $d = new DateTime($startDate);
    $d->modify("+$cycleLength days");
    return $d;
}

// ─── Setup: ambil user Sarah ──────────────────────────────
$sarah = dbQ("SELECT * FROM users WHERE email = 'sarah@email.com'")->fetch(PDO::FETCH_ASSOC);
if (!$sarah) {
    echo "❌ FATAL: User sarah@email.com tidak ada. Import cyclej_db.sql terlebih dahulu.\n";
    exit(1);
}
$uid = $sarah['id'];

// ═══════════════════════════════════════════════
// TEST GRUP 1: Insert siklus baru
// ═══════════════════════════════════════════════
$testStart = '2026-05-05';
$testEnd   = '2026-05-10';

try {
    // Hapus test data lama dulu jika ada
    dbQ("DELETE FROM cycles WHERE user_id = ? AND start_date = ?", [$uid, $testStart]);

    dbQ(
        "INSERT INTO cycles (user_id, start_date, end_date, cycle_length, notes) VALUES (?, ?, ?, ?, ?)",
        [$uid, $testStart, $testEnd, 29, 'Siklus test otomatis']
    );
    $inserted = dbQ("SELECT * FROM cycles WHERE user_id = ? AND start_date = ?", [$uid, $testStart])->fetch(PDO::FETCH_ASSOC);
    test('Insert siklus baru berhasil', !empty($inserted['id']), "ID: " . ($inserted['id'] ?? '-'));
    test('end_date tersimpan benar', $inserted['end_date'] === $testEnd, "end_date: {$inserted['end_date']}");
    test('cycle_length tersimpan benar', (int)$inserted['cycle_length'] === 29, "cycle_length: {$inserted['cycle_length']}");
} catch (Exception $e) {
    test('Insert siklus baru berhasil', false, $e->getMessage());
}

// ═══════════════════════════════════════════════
// TEST GRUP 2: Kalkulasi cycle day
// ═══════════════════════════════════════════════
$latestCycle = dbQ(
    "SELECT * FROM cycles WHERE user_id = ? ORDER BY start_date DESC LIMIT 1",
    [$uid]
)->fetch(PDO::FETCH_ASSOC);

if ($latestCycle) {
    $cycleDay = calcCycleDay($latestCycle['start_date']);
    test('Cycle day terhitung (positif)', $cycleDay >= 1, "Hari ke-{$cycleDay} dari {$latestCycle['start_date']}");
    test('Cycle day tidak melebihi panjang siklus', $cycleDay <= 35, "Hari ke-{$cycleDay} (maks wajar: 35)");
}

// ═══════════════════════════════════════════════
// TEST GRUP 3: Estimasi ovulasi
// ═══════════════════════════════════════════════
$cycleLen = (int)$sarah['cycle_length_avg']; // 28
$ovulDate = calcOvulation($latestCycle['start_date'], $cycleLen);
test(
    'Estimasi ovulasi terhitung',
    $ovulDate instanceof DateTime,
    'Ovulasi: ' . $ovulDate->format('d M Y')
);
// Ovulasi harus 14 hari sebelum akhir siklus
$expectedOvul = new DateTime($latestCycle['start_date']);
$expectedOvul->modify('+' . ($cycleLen - 14) . ' days');
test(
    'Ovulasi = start + (cycleLen - 14) hari',
    $ovulDate->format('Y-m-d') === $expectedOvul->format('Y-m-d'),
    'Expected: ' . $expectedOvul->format('Y-m-d') . ', Got: ' . $ovulDate->format('Y-m-d')
);

// ═══════════════════════════════════════════════
// TEST GRUP 4: Masa subur
// ═══════════════════════════════════════════════
$fertile = calcFertileWindow($ovulDate);
$daysGap = (int)(new DateTime($fertile['start']->format('Y-m-d')))->diff(new DateTime($fertile['end']->format('Y-m-d')))->days;
test('Masa subur: window 6 hari (ovulasi-5 s/d ovulasi+1)', $daysGap === 6, "Gap: {$daysGap} hari");
test('Masa subur mulai sebelum ovulasi', $fertile['start'] < $ovulDate, $fertile['start']->format('d M Y') . ' < ' . $ovulDate->format('d M Y'));

// ═══════════════════════════════════════════════
// TEST GRUP 5: Estimasi haid berikutnya
// ═══════════════════════════════════════════════
$nextPeriod = calcNextPeriod($latestCycle['start_date'], $cycleLen);
test('Haid berikutnya terhitung', $nextPeriod instanceof DateTime, 'Next period: ' . $nextPeriod->format('d M Y'));
test('Haid berikutnya di masa depan (atau sangat dekat)', $nextPeriod >= new DateTime('-5 days'), $nextPeriod->format('Y-m-d'));

// ═══════════════════════════════════════════════
// TEST GRUP 6: Statistik siklus
// ═══════════════════════════════════════════════
$stats = dbQ(
    "SELECT
        AVG(cycle_length)   AS avg_cycle,
        MIN(cycle_length)   AS min_cycle,
        MAX(cycle_length)   AS max_cycle,
        AVG(DATEDIFF(end_date, start_date) + 1) AS avg_period
     FROM cycles
     WHERE user_id = ? AND cycle_length IS NOT NULL AND end_date IS NOT NULL",
    [$uid]
)->fetch(PDO::FETCH_ASSOC);

test('Rata-rata siklus terhitung', $stats['avg_cycle'] !== null, 'AVG: ' . round($stats['avg_cycle'], 1) . ' hari');
test('Siklus terpendek terhitung',  $stats['min_cycle'] !== null, 'MIN: ' . $stats['min_cycle'] . ' hari');
test('Siklus terpanjang terhitung', $stats['max_cycle'] !== null, 'MAX: ' . $stats['max_cycle'] . ' hari');
test('Rata-rata durasi haid terhitung', $stats['avg_period'] !== null, 'AVG period: ' . round($stats['avg_period'], 1) . ' hari');
test('Rata-rata siklus dalam range wajar (21-35)', $stats['avg_cycle'] >= 21 && $stats['avg_cycle'] <= 35, round($stats['avg_cycle'], 1) . ' hari');

// ─── Cleanup ──────────────────────────────────────────────
dbQ("DELETE FROM cycles WHERE user_id = ? AND start_date = ? AND notes = 'Siklus test otomatis'", [$uid, $testStart]);

// ─── Output ───────────────────────────────────────────────
$isCLI = PHP_SAPI === 'cli';
if ($isCLI) {
    echo "\n=== TEST CYCLE — CycleJels ===\n\n";
    foreach ($tests as $t) {
        $d = $t['detail'] ? " ({$t['detail']})" : '';
        echo "{$t['icon']} " . ($t['ok'] ? '[PASS]' : '[FAIL]') . " {$t['name']}{$d}\n";
    }
    echo "\n─────────────────────────\n";
    echo "Hasil: {$pass} PASS, {$fail} FAIL\n";
    echo ($fail === 0) ? "🎉 Semua test lulus!\n\n" : "⚠️  {$fail} test gagal.\n\n";
} else {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Test Cycle</title>
    <style>body{font-family:system-ui,sans-serif;max-width:700px;margin:2rem auto;padding:0 1rem;background:#fff8f8}h1{color:#98415e}
    .card{background:#fff;border-radius:12px;padding:.9rem;margin:.4rem 0;border:1px solid #efdfe1;display:flex;gap:.75rem}
    .pass{border-left:4px solid #16a34a}.fail{border-left:4px solid #dc2626}
    .lbl{font-weight:600;font-size:.9rem}.dtl{font-size:.8rem;color:#666;margin-top:.2rem}
    .sum{margin-top:1.5rem;padding:1rem;border-radius:12px;font-weight:700;text-align:center}
    .ok{background:#f0fdf4;color:#16a34a}.err{background:#fef2f2;color:#dc2626}</style></head><body>";
    echo "<h1>🌸 Test Cycle — CycleJels</h1><p><b>" . ($pass+$fail) . "</b> test | <b style='color:#16a34a'>{$pass} PASS</b> | <b style='color:#dc2626'>{$fail} FAIL</b></p>";
    foreach ($tests as $t) {
        $cls = $t['ok'] ? 'pass' : 'fail';
        echo "<div class='card $cls'><span style='font-size:1.2rem'>{$t['icon']}</span><div><div class='lbl'>{$t['name']}</div>" . ($t['detail'] ? "<div class='dtl'>{$t['detail']}</div>" : '') . "</div></div>";
    }
    $sc = $fail === 0 ? 'ok' : 'err';
    $sm = $fail === 0 ? '🎉 Semua test lulus!' : "⚠️ {$fail} test gagal.";
    echo "<div class='sum $sc'>$sm</div><p style='color:#888;font-size:.8rem;margin-top:1rem'>⚠️ Hapus folder <code>test/</code> sebelum deploy.</p></body></html>";
}
