#!/usr/bin/env php
<?php
/**
 * test/run_all.php
 * Jalankan semua test sekaligus via CLI
 * Usage: php test/run_all.php
 */

$tests = [
    'test_auth.php'  => 'Auth Flow (Register, Login, Reset Password)',
    'test_cycle.php' => 'Cycle & Kalkulasi Siklus',
    'test_mood.php'  => 'Mood Log & Gejala',
];

$dir     = __DIR__;
$allPass = 0;
$allFail = 0;

echo "\n";
echo "╔══════════════════════════════════════════╗\n";
echo "║   🌸  CYCLE'J — TEST RUNNER              ║\n";
echo "╚══════════════════════════════════════════╝\n\n";

foreach ($tests as $file => $desc) {
    echo "▶ $desc\n";
    echo str_repeat('─', 46) . "\n";

    ob_start();
    $returnCode = 0;

    // Jalankan script test dan capture output
    $output = [];
    exec("php " . escapeshellarg("$dir/$file") . " 2>&1", $output, $returnCode);

    $text = implode("\n", $output);
    echo $text . "\n\n";

    // Hitung pass/fail dari output
    preg_match('/(\d+) PASS/', $text, $mPass);
    preg_match('/(\d+) FAIL/', $text, $mFail);
    $allPass += (int)($mPass[1] ?? 0);
    $allFail += (int)($mFail[1] ?? 0);

    ob_end_clean();
}

$total = $allPass + $allFail;
echo "╔══════════════════════════════════════════╗\n";
echo "║   TOTAL HASIL                            ║\n";
echo "╠══════════════════════════════════════════╣\n";
printf("║   Total  : %-30s ║\n", "$total test");
printf("║   ✅ PASS : %-30s ║\n", "$allPass test");
printf("║   ❌ FAIL : %-30s ║\n", "$allFail test");
echo "╚══════════════════════════════════════════╝\n";

if ($allFail === 0) {
    echo "\n🎉 Semua test lulus! Aplikasi siap dijalankan.\n\n";
} else {
    echo "\n⚠️  Ada $allFail test gagal. Periksa output di atas.\n\n";
}

exit($allFail > 0 ? 1 : 0);
