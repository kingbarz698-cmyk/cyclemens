<?php
/**
 * views/statistics/index.php
 * Requires: $avgCycleLength, $avgPeriodLength, $shortestCycle, $longestCycle,
 *           $moodDistribution, $topSymptoms, $monthlyData, $monthlyMoodAvg
 */

$activePage = 'statistics';
$pageTitle  = "Statistik – CycleJels";

// Dari controller — jika kosong berarti belum ada data
$avgCycleLength  = (int)($avgCycleLength  ?? 28);
$avgPeriodLength = (int)($avgPeriodLength ?? 5);
$shortestCycle   = (int)($shortestCycle   ?? $avgCycleLength);
$longestCycle    = (int)($longestCycle    ?? $avgCycleLength);

// FIX: jika tidak ada data dari DB, tampilkan data kosong (bukan dummy)
$hasRealData      = !empty($moodDistribution) || !empty($monthlyData);
$moodDistribution = $moodDistribution ?? [];
$topSymptoms      = $topSymptoms      ?? [];
$monthlyData      = $monthlyData      ?? [];
$monthlyMoodAvg   = $monthlyMoodAvg   ?? [];

// Primary mood
$primaryMood    = 'Tenang';
$moodEmojiMap   = ['happy' => '😊 Senang', 'calm' => '😌 Tenang', 'sad' => '😢 Sedih', 'tired' => '😴 Lelah', 'angry' => '😠 Marah'];
if (!empty($moodDistribution)) {
    arsort($moodDistribution);
    $topMoodKey  = array_key_first($moodDistribution);
    $primaryMood = $moodEmojiMap[$topMoodKey] ?? 'Tenang';
}

// Top symptom
$topSymptomName = !empty($topSymptoms) ? ($topSymptoms[0]['name'] ?? 'Kram') : 'Kram';

// SVG helpers
$svgW = 320; $svgH = 160;
$padL = 36;  $padR = 16; $padT = 16; $padB = 30;
$plotW = $svgW - $padL - $padR;
$plotH = $svgH - $padT - $padB;

// LINE CHART — Cycle length
$lengths = array_column($monthlyData, 'length');
$months  = array_column($monthlyData, 'month');
$minL    = empty($lengths) ? 20 : min($lengths) - 4;
$maxL    = empty($lengths) ? 36 : max($lengths) + 4;
$n       = count($lengths);

function mapX(int $i, int $n, float $plotW, float $padL): float {
    return $padL + ($n > 1 ? ($i / ($n - 1)) * $plotW : $plotW / 2);
}
function mapY(float $v, float $min, float $max, float $plotH, float $padT): float {
    return $padT + $plotH - (($v - $min) / max($max - $min, 1)) * $plotH;
}

$points = [];
for ($i = 0; $i < $n; $i++) {
    $points[] = round(mapX($i, $n, $plotW, $padL), 2) . ',' . round(mapY($lengths[$i], $minL, $maxL, $plotH, $padT), 2);
}
$polylinePoints = implode(' ', $points);

// Fill path for area chart
$areaPath = "M " . $points[0];
for ($i = 1; $i < $n; $i++) $areaPath .= " L " . $points[$i];
$lastX = round(mapX($n-1, $n, $plotW, $padL), 2);
$firstX = round(mapX(0, $n, $plotW, $padL), 2);
$baseY = $padT + $plotH;
$areaPath .= " L {$lastX},{$baseY} L {$firstX},{$baseY} Z";

// Y-axis labels
$yLabels = [];
for ($v = $minL; $v <= $maxL; $v += 4) {
    $y = round(mapY($v, $minL, $maxL, $plotH, $padT), 2);
    $yLabels[] = ['v' => $v, 'y' => $y];
}

// DONUT CHART — Mood distribution
$moodColors = ['happy' => '#ff94b4', 'calm' => '#b4a0fe', 'sad' => '#efdfe1', 'tired' => '#f6b999', 'angry' => '#98415e'];
$moodLabels = ['happy' => 'Senang', 'calm' => 'Tenang', 'sad' => 'Sedih', 'tired' => 'Lelah', 'angry' => 'Marah'];
$cx = 80; $cy = 80; $r = 60; $inner = 38;
$total = array_sum($moodDistribution);
$angle = -90;
$donutSegments = [];
foreach ($moodDistribution as $mood => $pct) {
    if ($pct <= 0) continue;
    $sweep  = ($pct / max($total,1)) * 360;
    $color  = $moodColors[$mood] ?? '#efdfe1';
    $start  = $angle;
    $end    = $angle + $sweep;
    $x1 = round($cx + $r * cos(deg2rad($start)), 3);
    $y1 = round($cy + $r * sin(deg2rad($start)), 3);
    $x2 = round($cx + $r * cos(deg2rad($end)), 3);
    $y2 = round($cy + $r * sin(deg2rad($end)), 3);
    $ix1 = round($cx + $inner * cos(deg2rad($start)), 3);
    $iy1 = round($cy + $inner * sin(deg2rad($start)), 3);
    $ix2 = round($cx + $inner * cos(deg2rad($end)), 3);
    $iy2 = round($cy + $inner * sin(deg2rad($end)), 3);
    $largeArc = $sweep > 180 ? 1 : 0;
    $path = "M {$x1},{$y1} A {$r},{$r} 0 {$largeArc},1 {$x2},{$y2} L {$ix2},{$iy2} A {$inner},{$inner} 0 {$largeArc},0 {$ix1},{$iy1} Z";
    $donutSegments[] = ['path' => $path, 'color' => $color, 'mood' => $mood, 'pct' => $pct];
    $angle = $end;
}

// BAR CHART — Monthly mood avg
$scores   = array_column($monthlyMoodAvg, 'score');
$mMonths  = array_column($monthlyMoodAvg, 'month');
$maxScore = 10;
$bW = $svgW; $bH = 140;
$bPadL = 32; $bPadR = 12; $bPadT = 10; $bPadB = 28;
$bPlotW = $bW - $bPadL - $bPadR;
$bPlotH = $bH - $bPadT - $bPadB;
$barCount = count($scores);
$barW     = $barCount > 0 ? max(8, ($bPlotW / $barCount) * 0.55) : 20;
$barGap   = $barCount > 0 ? $bPlotW / $barCount : $bPlotW;

?>

<!-- ===== HEADER ===== -->
<section class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-4xl font-bold tracking-tight text-[#22191b]">Statistik</h1>
        <p class="text-[#544246] mt-1">Pahami pola tubuh dan mentalmu.</p>
    </div>
    <a href="/cycle-j/export"
       class="px-5 py-2.5 bg-[#98415e] text-white rounded-full text-sm font-bold hover:bg-[#7a2846] transition-colors self-start sm:self-auto">
        Generate Laporan
    </a>
</section>

<?php if (!$hasRealData): ?>
<!-- Banner: belum cukup data -->
<div class="glass-card rounded-2xl p-5 mb-6 flex items-start gap-4 border border-[#b4a0fe]">
    <span class="material-symbols-outlined text-[#6350a8] mt-0.5 flex-shrink-0" style="font-variation-settings:'FILL' 1;">info</span>
    <div>
        <h3 class="text-sm font-bold text-[#22191b] mb-1">Statistik Belum Tersedia</h3>
        <p class="text-sm text-[#544246]">Statistik dihitung dari data yang kamu catat. Mulai catat haid di <strong>Kalender</strong> dan mood di <strong>Mood &amp; Gejala</strong> agar statistik muncul secara otomatis.</p>
    </div>
</div>
<?php endif; ?>

<!-- ===== TOP STATS CARDS ===== -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

    <div class="glass-card rounded-2xl p-5">
        <div class="flex justify-between items-start mb-2">
            <span class="w-9 h-9 rounded-full bg-[#ffd9e1] flex items-center justify-center text-[#98415e]">
                <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1;">sync</span>
            </span>
            <span class="px-2 py-0.5 bg-[#ffd9e1] text-[#98415e] rounded-full text-[10px] font-bold">Rata-rata</span>
        </div>
        <p class="text-xs text-[#544246] mt-2">Rata-rata Siklus</p>
        <p class="text-3xl font-bold text-[#22191b] leading-tight"><?= $avgCycleLength ?> <span class="text-base font-normal text-[#544246]">Hari</span></p>
    </div>

    <div class="glass-card rounded-2xl p-5">
        <div class="flex justify-between items-start mb-2">
            <span class="w-9 h-9 rounded-full bg-[#e7deff] flex items-center justify-center text-[#6350a8]">
                <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1;">water_drop</span>
            </span>
            <span class="px-2 py-0.5 bg-[#e7deff] text-[#6350a8] rounded-full text-[10px] font-bold">Rata-rata</span>
        </div>
        <p class="text-xs text-[#544246] mt-2">Durasi Haid</p>
        <p class="text-3xl font-bold text-[#22191b] leading-tight"><?= $avgPeriodLength ?> <span class="text-base font-normal text-[#544246]">Hari</span></p>
    </div>

    <div class="glass-card rounded-2xl p-5">
        <div class="flex justify-between items-start mb-2">
            <span class="w-9 h-9 rounded-full bg-[#ffdbca] flex items-center justify-center text-[#82533a]">
                <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1;">sentiment_satisfied</span>
            </span>
            <span class="px-2 py-0.5 bg-[#ffdbca] text-[#82533a] rounded-full text-[10px] font-bold">Terbanyak</span>
        </div>
        <p class="text-xs text-[#544246] mt-2">Mood Utama</p>
        <p class="text-xl font-bold text-[#22191b] leading-tight"><?= htmlspecialchars($primaryMood) ?></p>
    </div>

    <div class="glass-card rounded-2xl p-5">
        <div class="flex justify-between items-start mb-2">
            <span class="w-9 h-9 rounded-full bg-[#ffdad6] flex items-center justify-center text-[#ba1a1a]">
                <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1;">health_and_safety</span>
            </span>
            <span class="px-2 py-0.5 bg-[#ffdad6] text-[#ba1a1a] rounded-full text-[10px] font-bold">Teratas</span>
        </div>
        <p class="text-xs text-[#544246] mt-2">Gejala Umum</p>
        <p class="text-xl font-bold text-[#22191b] leading-tight"><?= htmlspecialchars($topSymptomName) ?></p>
    </div>

</div>

<!-- ===== CYCLE LENGTH CHART + MOOD DONUT ===== -->
<div class="grid grid-cols-1 lg:grid-cols-5 gap-5 mb-6">

    <!-- Line Chart -->
    <div class="glass-card rounded-2xl p-5 lg:col-span-3">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-base font-semibold text-[#22191b]">Panjang Siklus</h2>
            <span class="text-xs text-[#867276]">6 bulan terakhir</span>
        </div>
        <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" class="w-full" xmlns="http://www.w3.org/2000/svg">
            <!-- Area fill -->
            <defs>
                <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#98415e" stop-opacity="0.18"/>
                    <stop offset="100%" stop-color="#98415e" stop-opacity="0.01"/>
                </linearGradient>
            </defs>
            <path d="<?= $areaPath ?>" fill="url(#areaGrad)"/>
            <!-- Grid lines -->
            <?php foreach ($yLabels as $yl): ?>
            <line x1="<?= $padL ?>" y1="<?= $yl['y'] ?>" x2="<?= $svgW - $padR ?>" y2="<?= $yl['y'] ?>"
                  stroke="#d9c0c5" stroke-width="0.7" stroke-dasharray="4,4"/>
            <text x="<?= $padL - 5 ?>" y="<?= $yl['y'] + 4 ?>" fill="#867276" font-size="9" text-anchor="end"><?= $yl['v'] ?></text>
            <?php endforeach; ?>
            <!-- Line -->
            <polyline points="<?= $polylinePoints ?>" fill="none" stroke="#98415e" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
            <!-- Dots + Labels -->
            <?php for ($i = 0; $i < $n; $i++):
                [$px, $py] = explode(',', $points[$i]);
            ?>
            <circle cx="<?= $px ?>" cy="<?= $py ?>" r="4.5" fill="#98415e"/>
            <circle cx="<?= $px ?>" cy="<?= $py ?>" r="7" fill="#98415e" opacity="0.15"/>
            <text x="<?= $px ?>" y="<?= $padT + $plotH + 18 ?>" fill="#544246" font-size="9" text-anchor="middle"><?= $months[$i] ?></text>
            <?php endfor; ?>
        </svg>
    </div>

    <!-- Donut Chart -->
    <div class="glass-card rounded-2xl p-5 lg:col-span-2">
        <div class="flex justify-between items-center mb-3">
            <h2 class="text-base font-semibold text-[#22191b]">Distribusi Mood</h2>
        </div>
        <div class="flex flex-col sm:flex-row lg:flex-col items-center gap-4">
            <svg viewBox="0 0 160 160" class="w-36 h-36 flex-shrink-0" xmlns="http://www.w3.org/2000/svg">
                <?php foreach ($donutSegments as $seg): ?>
                <path d="<?= $seg['path'] ?>" fill="<?= $seg['color'] ?>"/>
                <?php endforeach; ?>
                <!-- Center -->
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $inner - 2 ?>" fill="white"/>
                <text x="<?= $cx ?>" y="<?= $cy - 5 ?>" fill="#22191b" font-size="13" font-weight="bold" text-anchor="middle"><?= array_values($moodDistribution)[0] ?? 0 ?>%</text>
                <text x="<?= $cx ?>" y="<?= $cy + 10 ?>" fill="#544246" font-size="9" text-anchor="middle"><?= array_keys($moodDistribution)[0] ?? '' ?></text>
            </svg>
            <div class="flex flex-col gap-2 w-full">
                <?php foreach ($moodDistribution as $mood => $pct):
                    $color = $moodColors[$mood] ?? '#efdfe1';
                    $label = $moodLabels[$mood] ?? $mood;
                ?>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color:<?= $color ?>"></span>
                    <span class="text-xs text-[#544246] flex-1"><?= htmlspecialchars($label) ?></span>
                    <span class="text-xs font-bold text-[#22191b]"><?= $pct ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

<!-- ===== SYMPTOMS FREQUENCY ===== -->
<div class="glass-card rounded-2xl p-5 mb-6">
    <h2 class="text-base font-semibold text-[#22191b] mb-4">Frekuensi Gejala</h2>
    <div class="space-y-3">
        <?php
        $symColors = ['#98415e', '#6350a8', '#82533a', '#ba1a1a'];
        foreach ((array)$topSymptoms as $i => $sym):
            $pct   = (int)($sym['percent'] ?? 0);
            $color = $symColors[$i % count($symColors)];
        ?>
        <div>
            <div class="flex justify-between items-center mb-1">
                <span class="text-sm font-medium text-[#22191b]"><?= htmlspecialchars($sym['name']) ?></span>
                <span class="text-sm font-bold" style="color:<?= $color ?>"><?= $pct ?>%</span>
            </div>
            <div class="h-2.5 bg-[#efdfe1] rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-700" style="width:<?= $pct ?>%;background-color:<?= $color ?>"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ===== MONTHLY MOOD BAR CHART ===== -->
<div class="glass-card rounded-2xl p-5 mb-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-base font-semibold text-[#22191b]">Rata-rata Mood Bulanan</h2>
        <span class="text-xs text-[#867276]">Skala 0–10</span>
    </div>
    <svg viewBox="0 0 <?= $bW ?> <?= $bH ?>" class="w-full" xmlns="http://www.w3.org/2000/svg">
        <?php
        $bColors = ['#ccbdff','#98415e','#b4a0fe','#ff94b4','#98415e','#6350a8'];
        for ($i = 0; $i < $barCount; $i++):
            $score  = (float)$scores[$i];
            $barH   = (($score / $maxScore) * $bPlotH);
            $bx     = $bPadL + $i * $barGap + ($barGap - $barW) / 2;
            $by     = $bPadT + $bPlotH - $barH;
            $color  = $bColors[$i % count($bColors)];
        ?>
        <!-- Bar -->
        <rect x="<?= round($bx,2) ?>" y="<?= round($by,2) ?>" width="<?= round($barW,2) ?>" height="<?= round($barH,2) ?>"
              rx="4" fill="<?= $color ?>" opacity="0.85"/>
        <!-- Score label -->
        <text x="<?= round($bx + $barW/2, 2) ?>" y="<?= round($by - 4, 2) ?>"
              fill="#22191b" font-size="9" font-weight="bold" text-anchor="middle"><?= $score ?></text>
        <!-- Month label -->
        <text x="<?= round($bx + $barW/2, 2) ?>" y="<?= $bH - 6 ?>"
              fill="#544246" font-size="9" text-anchor="middle"><?= htmlspecialchars($mMonths[$i]) ?></text>
        <?php endfor; ?>
        <!-- Baseline -->
        <line x1="<?= $bPadL ?>" y1="<?= $bPadT + $bPlotH ?>" x2="<?= $bW - $bPadR ?>" y2="<?= $bPadT + $bPlotH ?>"
              stroke="#d9c0c5" stroke-width="1"/>
    </svg>
</div>

<!-- ===== ADDITIONAL STATS ===== -->
<div class="grid grid-cols-2 gap-4 mb-2">
    <div class="glass-card rounded-2xl p-5 text-center">
        <span class="material-symbols-outlined text-[#6350a8] text-2xl mb-1 block" style="font-variation-settings:'FILL' 1;">arrow_downward</span>
        <p class="text-xs text-[#544246]">Siklus Terpendek</p>
        <p class="text-2xl font-bold text-[#22191b]"><?= $shortestCycle ?> <span class="text-sm font-normal text-[#544246]">Hari</span></p>
    </div>
    <div class="glass-card rounded-2xl p-5 text-center">
        <span class="material-symbols-outlined text-[#98415e] text-2xl mb-1 block" style="font-variation-settings:'FILL' 1;">arrow_upward</span>
        <p class="text-xs text-[#544246]">Siklus Terpanjang</p>
        <p class="text-2xl font-bold text-[#22191b]"><?= $longestCycle ?> <span class="text-sm font-normal text-[#544246]">Hari</span></p>
    </div>
</div>

