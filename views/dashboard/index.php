<?php // views/dashboard/index.php ?>

<div class="space-y-6 fade-children">

    <!-- ===== GREETING ===== -->
    <div>
        <h2 class="text-headline-md font-bold text-on-surface">
            Halo, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?> 👋
        </h2>
        <p class="text-body-sm text-on-surface-variant mt-0.5">
            <?= date('l, d F Y') ?>
        </p>
    </div>

    <?php if (!$cycleInfo['has_data']): ?>
    <!-- ===== NO DATA STATE ===== -->
    <div class="card p-6 text-center">
        <span class="material-symbols-outlined text-[48px] text-primary-container mb-3 block">calendar_month</span>
        <h3 class="text-headline-sm font-semibold text-on-surface mb-2">Mulai Catat Siklusmu</h3>
        <p class="text-body-sm text-on-surface-variant mb-4">Catat tanggal pertama haid terakhir untuk mendapatkan prediksi siklus.</p>
        <a href="<?= APP_URL ?>/calendar"
           class="btn-primary inline-flex items-center gap-2 px-6 py-3 rounded-full text-body-md font-semibold">
            <span class="material-symbols-outlined text-[18px]">add</span>
            Catat Siklus Pertama
        </a>
    </div>

    <?php else: ?>

    <!-- ===== PHASE BANNER ===== -->
    <?php
    $phaseLabel = [
        'menstruation' => ['label' => 'Fase Menstruasi 🩸',   'bg' => 'bg-primary-fixed/60',   'text' => 'text-on-primary-container'],
        'follicular'   => ['label' => 'Fase Folikular 🌱',    'bg' => 'bg-secondary-fixed/60', 'text' => 'text-on-secondary-container'],
        'fertile'      => ['label' => 'Masa Subur 🌸',        'bg' => 'bg-tertiary-container/50', 'text' => 'text-on-surface'],
        'luteal'       => ['label' => 'Fase Luteal 🌙',       'bg' => 'bg-surface-container-high', 'text' => 'text-on-surface'],
    ];
    $ph = $phaseLabel[$cycleInfo['phase']] ?? ['label' => 'Fase Tidak Diketahui', 'bg' => 'bg-surface-container', 'text' => 'text-on-surface'];
    ?>
    <div class="rounded-3xl p-4 flex items-center gap-3 <?= $ph['bg'] ?> <?= $ph['text'] ?>">
        <span class="material-symbols-outlined text-[28px]">water_drop</span>
        <div>
            <p class="text-body-sm font-semibold"><?= $ph['label'] ?></p>
            <p class="text-body-sm opacity-80">Hari ke-<?= $cycleInfo['cycle_day'] ?> dari siklus <?= $cycleInfo['cycle_length'] ?>-hari</p>
        </div>
    </div>

    <!-- ===== STAT CARDS ===== -->
    <div class="grid grid-cols-2 gap-3">

        <!-- Haid berikutnya -->
        <div class="stat-card">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-primary text-[20px]">event</span>
                <span class="text-label-sm text-on-surface-variant uppercase tracking-wider">Haid Berikutnya</span>
            </div>
            <?php $dun = $cycleInfo['days_until_next']; ?>
            <p class="text-headline-sm font-bold text-on-surface">
                <?php if ($dun > 0): ?>
                    <?= $dun ?> hari lagi
                <?php elseif ($dun === 0): ?>
                    Hari ini!
                <?php else: ?>
                    <?= abs($dun) ?> hari lalu
                <?php endif; ?>
            </p>
            <p class="text-body-sm text-on-surface-variant mt-0.5"><?= $cycleInfo['next_period_formatted'] ?></p>
        </div>

        <!-- Ovulasi -->
        <div class="stat-card">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-tertiary text-[20px]">diamond</span>
                <span class="text-label-sm text-on-surface-variant uppercase tracking-wider">Estimasi Ovulasi</span>
            </div>
            <p class="text-headline-sm font-bold text-on-surface"><?= $cycleInfo['ovulation_formatted'] ?></p>
            <p class="text-body-sm text-on-surface-variant mt-0.5">Subur: <?= $cycleInfo['fertile_formatted'] ?></p>
        </div>

        <!-- Panjang siklus -->
        <div class="stat-card">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-secondary text-[20px]">repeat</span>
                <span class="text-label-sm text-on-surface-variant uppercase tracking-wider">Panjang Siklus</span>
            </div>
            <p class="text-headline-sm font-bold text-on-surface"><?= $cycleInfo['cycle_length'] ?> hari</p>
            <p class="text-body-sm text-on-surface-variant mt-0.5">Rata-rata personal</p>
        </div>

        <!-- Durasi haid -->
        <div class="stat-card">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-primary text-[20px]">schedule</span>
                <span class="text-label-sm text-on-surface-variant uppercase tracking-wider">Durasi Haid</span>
            </div>
            <p class="text-headline-sm font-bold text-on-surface"><?= $cycleInfo['period_length'] ?? 5 ?> hari</p>
            <p class="text-body-sm text-on-surface-variant mt-0.5">Rata-rata personal</p>
        </div>
    </div>

    <?php endif; ?>

    <!-- ===== MOOD HARI INI ===== -->
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-headline-sm font-semibold text-on-surface">Mood Hari Ini</h3>
            <a href="<?= APP_URL ?>/mood" class="text-body-sm text-primary font-medium hover:underline">
                <?= $todayMood ? 'Edit' : 'Catat' ?>
            </a>
        </div>

        <?php if ($todayMood): ?>
        <?php
        $moodEmoji = ['happy' => '😊', 'calm' => '😌', 'sad' => '😢', 'tired' => '😴', 'angry' => '😠'];
        $moodLabel = ['happy' => 'Senang', 'calm' => 'Tenang', 'sad' => 'Sedih', 'tired' => 'Lelah', 'angry' => 'Marah'];
        $mood = $todayMood['mood'];
        ?>
        <div class="flex items-center gap-3">
            <span class="text-4xl"><?= $moodEmoji[$mood] ?? '😐' ?></span>
            <div>
                <p class="text-body-md font-semibold text-on-surface"><?= $moodLabel[$mood] ?? ucfirst($mood) ?></p>
                <?php if (!empty($todayMood['symptoms'])): ?>
                <p class="text-body-sm text-on-surface-variant">
                    Gejala: <?= implode(', ', array_map(fn($s) => str_replace('_', ' ', $s), $todayMood['symptoms'])) ?>
                </p>
                <?php endif; ?>
                <?php if ($todayMood['notes']): ?>
                <p class="text-body-sm text-on-surface-variant italic">"<?= htmlspecialchars($todayMood['notes']) ?>"</p>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="text-center py-4">
            <p class="text-on-surface-variant text-body-sm mb-3">Bagaimana perasaanmu hari ini?</p>
            <a href="<?= APP_URL ?>/mood"
               class="btn-primary inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-body-sm font-semibold">
                <span class="material-symbols-outlined text-[18px]">mood</span>
                Catat Mood
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== QUICK ACTIONS ===== -->
    <div class="grid grid-cols-3 gap-3">
        <a href="<?= APP_URL ?>/calendar"
           class="flex flex-col items-center gap-2 p-4 bg-primary-fixed/50 rounded-2xl hover:bg-primary-fixed/70 transition-colors text-on-primary-container">
            <span class="material-symbols-outlined text-[28px]">calendar_month</span>
            <span class="text-body-sm font-semibold text-center leading-tight">Kalender</span>
        </a>
        <a href="<?= APP_URL ?>/statistics"
           class="flex flex-col items-center gap-2 p-4 bg-secondary-fixed/40 rounded-2xl hover:bg-secondary-fixed/60 transition-colors text-on-secondary-container">
            <span class="material-symbols-outlined text-[28px]">bar_chart</span>
            <span class="text-body-sm font-semibold text-center leading-tight">Statistik</span>
        </a>
        <a href="<?= APP_URL ?>/export"
           class="flex flex-col items-center gap-2 p-4 bg-surface-container-high rounded-2xl hover:bg-surface-container-highest transition-colors text-on-surface-variant">
            <span class="material-symbols-outlined text-[28px]">download</span>
            <span class="text-body-sm font-semibold text-center leading-tight">Export</span>
        </a>
    </div>

</div>
