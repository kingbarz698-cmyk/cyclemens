<?php
/**
 * views/mood/index.php
 * Requires: $todayLog (null or array), $monthLogs (array)
 */

$activePage = 'mood';
$pageTitle  = "Mood & Gejala – CycleJels";

$todayLog   = $todayLog  ?? null;
$monthLogs  = $monthLogs ?? [];

// Pre-fill from today's log
$currentMood     = $todayLog['mood']     ?? null;
$currentSymptoms = $todayLog['symptoms'] ?? [];
if (is_string($currentSymptoms)) {
    $currentSymptoms = json_decode($currentSymptoms, true) ?? [];
}
$currentNotes = $todayLog['notes'] ?? '';

$moodOptions = [
    'happy' => ['emoji' => '😊', 'label' => 'Senang',  'color' => '#98415e', 'bg' => '#ffd9e1'],
    'calm'  => ['emoji' => '😌', 'label' => 'Tenang',  'color' => '#6350a8', 'bg' => '#e7deff'],
    'sad'   => ['emoji' => '😢', 'label' => 'Sedih',   'color' => '#544246', 'bg' => '#efdfe1'],
    'tired' => ['emoji' => '😴', 'label' => 'Lelah',   'color' => '#82533a', 'bg' => '#ffdbca'],
    'angry' => ['emoji' => '😠', 'label' => 'Marah',   'color' => '#ba1a1a', 'bg' => '#ffdad6'],
];

$symptomList = [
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

// Month log calendar data for mini display
$bulanNames = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

?>

<!-- ===== HEADER ===== -->
<section class="mb-7">
    <h1 class="text-4xl font-bold tracking-tight text-[#22191b]">Mood & Gejala</h1>
    <p class="text-[#544246] mt-1">
        <?= date('d') . ' ' . $bulanNames[(int)date('m')] . ' ' . date('Y') ?>
        <?php if ($todayLog): ?>
        &nbsp;·&nbsp;<span class="text-[#98415e] font-semibold">Sudah dicatat ✓</span>
        <?php endif; ?>
    </p>
</section>

<!-- ===== MOOD SECTION ===== -->
<div class="glass-card rounded-2xl p-6 mb-6">
    <h2 class="text-base font-semibold text-[#22191b] mb-4">Bagaimana perasaanmu?</h2>

    <div class="grid grid-cols-5 gap-2 mb-2" id="mood-buttons">
        <?php foreach ($moodOptions as $key => $opt):
            $isSelected = ($currentMood === $key);
            $ringStyle  = $isSelected ? "box-shadow:0 0 0 3px {$opt['color']}40;" : '';
            $bgStyle    = $isSelected ? "background-color:{$opt['bg']};" : 'background-color:#fff;';
        ?>
        <button type="button"
                data-mood="<?= $key ?>"
                onclick="selectMood('<?= $key ?>', this)"
                class="flex flex-col items-center gap-1.5 py-3 px-1 rounded-2xl border-2 cursor-pointer transition-all duration-200 active:scale-95"
                style="<?= $bgStyle . $ringStyle ?>border-color:<?= $isSelected ? $opt['color'] : '#d9c0c5' ?>">
            <span class="text-2xl leading-none"><?= $opt['emoji'] ?></span>
            <span class="text-[11px] font-bold" style="color:<?= $opt['color'] ?>"><?= $opt['label'] ?></span>
        </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- ===== SYMPTOMS SECTION ===== -->
<div class="glass-card rounded-2xl p-6 mb-6">
    <h2 class="text-base font-semibold text-[#22191b] mb-4">Gejala yang dirasakan</h2>

    <div class="flex flex-wrap gap-2" id="symptom-chips">
        <?php foreach ($symptomList as $key => $label):
            $isActive = in_array($key, $currentSymptoms);
            $activeStyle = $isActive
                ? 'background-color:#98415e;color:#fff;border-color:#98415e;'
                : 'background-color:#fff;color:#544246;border-color:#d9c0c5;';
        ?>
        <button type="button"
                data-symptom="<?= $key ?>"
                onclick="toggleSymptom('<?= $key ?>', this)"
                class="px-4 py-2 rounded-full border-2 text-sm font-medium transition-all duration-200 active:scale-95"
                style="<?= $activeStyle ?>">
            <?= htmlspecialchars($label) ?>
        </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- ===== NOTES SECTION ===== -->
<div class="glass-card rounded-2xl p-6 mb-6">
    <h2 class="text-base font-semibold text-[#22191b] mb-3">Catatan Bebas</h2>
    <textarea id="mood-notes"
              rows="4"
              placeholder="Tulis catatan tentang perasaan atau kondisimu hari ini..."
              class="w-full rounded-xl border border-[#d9c0c5] bg-white px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 resize-none transition"
    ><?= htmlspecialchars($currentNotes) ?></textarea>
</div>

<!-- ===== SAVE BUTTON ===== -->
<button id="save-btn"
        onclick="saveMood()"
        class="w-full py-4 bg-[#98415e] text-white rounded-2xl text-base font-bold hover:bg-[#7a2846] active:scale-95 transition-all disabled:opacity-50 flex items-center justify-center gap-2 mb-8">
    <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1;">save</span>
    <?= $todayLog ? 'Update Catatan' : 'Simpan Catatan' ?>
</button>

<!-- ===== MONTHLY MOOD LOG ===== -->
<?php if (!empty($monthLogs)): ?>
<section class="glass-card rounded-2xl p-6">
    <h2 class="text-base font-semibold text-[#22191b] mb-4">Log Bulan Ini</h2>
    <div class="space-y-3">
        <?php foreach (array_slice((array)$monthLogs, 0, 10) as $log):
            $ts       = $log['log_date'] ? strtotime($log['log_date']) : null;
            $dateFmt  = $ts ? date('d', $ts) . ' ' . $bulanNames[(int)date('m',$ts)] : '–';
            $moodData = $moodOptions[$log['mood']] ?? ['emoji' => '❓', 'label' => $log['mood'], 'color' => '#544246', 'bg' => '#efdfe1'];
            $syms     = is_string($log['symptoms']) ? json_decode($log['symptoms'], true) : ($log['symptoms'] ?? []);
            $symLabels = array_map(fn($s) => $symptomList[$s] ?? $s, (array)$syms);
        ?>
        <div class="flex items-start gap-3 pb-3 border-b border-[#efdfe1] last:border-0">
            <div class="w-10 h-10 rounded-full flex items-center justify-center text-xl flex-shrink-0"
                 style="background-color:<?= $moodData['bg'] ?>">
                <?= $moodData['emoji'] ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-sm font-semibold" style="color:<?= $moodData['color'] ?>"><?= $moodData['label'] ?></span>
                    <span class="text-xs text-[#867276]"><?= $dateFmt ?></span>
                </div>
                <?php if (!empty($symLabels)): ?>
                <p class="text-xs text-[#544246] mt-0.5"><?= htmlspecialchars(implode(', ', $symLabels)) ?></p>
                <?php endif; ?>
                <?php if (!empty($log['notes'])): ?>
                <p class="text-xs text-[#544246] mt-0.5 italic truncate"><?= htmlspecialchars($log['notes']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<script src="/cycle-j/assets/js/mood.js"></script>
<script>
// Initialize state
let selectedMood = <?= json_encode($currentMood) ?>;
let selectedSymptoms = <?= json_encode(array_values($currentSymptoms)) ?>;

const moodColors = <?= json_encode(array_map(fn($v) => ['color' => $v['color'], 'bg' => $v['bg']], $moodOptions)) ?>;

function selectMood(mood, btn) {
    selectedMood = mood;
    document.querySelectorAll('#mood-buttons button').forEach(b => {
        const m  = b.dataset.mood;
        const mc = moodColors[m];
        b.style.backgroundColor = '#fff';
        b.style.borderColor     = '#d9c0c5';
        b.style.boxShadow       = '';
    });
    const mc = moodColors[mood];
    btn.style.backgroundColor = mc.bg;
    btn.style.borderColor     = mc.color;
    btn.style.boxShadow       = `0 0 0 3px ${mc.color}40`;
}

function toggleSymptom(symptom, btn) {
    const idx = selectedSymptoms.indexOf(symptom);
    if (idx === -1) {
        selectedSymptoms.push(symptom);
        btn.style.backgroundColor = '#98415e';
        btn.style.color           = '#fff';
        btn.style.borderColor     = '#98415e';
    } else {
        selectedSymptoms.splice(idx, 1);
        btn.style.backgroundColor = '#fff';
        btn.style.color           = '#544246';
        btn.style.borderColor     = '#d9c0c5';
    }
}

async function saveMood() {
    if (!selectedMood) {
        showError('Pilih mood terlebih dahulu.');
        return;
    }
    const btn = document.getElementById('save-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined animate-spin text-base">autorenew</span> Menyimpan...';

    try {
        const notes = document.getElementById('mood-notes').value;
        const res = await apiPost('/mood/save', {
            mood:     selectedMood,
            symptoms: selectedSymptoms,
            notes:    notes
        });

        if (res.success) {
            showSuccess('Catatan mood berhasil disimpan!');
            setTimeout(() => location.reload(), 1500);
        } else {
            showError(res.message || 'Gagal menyimpan.');
        }
    } catch(e) {
        showError('Terjadi kesalahan. Coba lagi.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined" style="font-variation-settings:\'FILL\' 1;">save</span> <?= $todayLog ? 'Update Catatan' : 'Simpan Catatan' ?>';
    }
}
</script>

