<?php
/**
 * views/calendar/index.php
 * Requires: $cycles, $moodLogs, $currentMonth, $currentYear, $calendarData
 */

$activePage = 'calendar';
$pageTitle  = "Kalender – CycleJels";

$monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

$currentMonth = (int)($currentMonth ?? date('n'));
$currentYear  = (int)($currentYear  ?? date('Y'));

// Build prev/next
$prevMonth = $currentMonth - 1;
$prevYear  = $currentYear;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $currentMonth + 1;
$nextYear  = $currentYear;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

// Calendar grid calculation
$firstDay    = (int) date('w', mktime(0,0,0,$currentMonth,1,$currentYear)); // 0=Sun
$daysInMonth = (int) date('t', mktime(0,0,0,$currentMonth,1,$currentYear));
$today       = date('Y-m-d');

// Color map per type
$typeColors = [
    'period'    => ['bg' => '#ffd9e1', 'text' => '#98415e',  'dot' => '#98415e'],
    'ovulation' => ['bg' => '#ffdbca', 'text' => '#82533a',  'dot' => '#82533a'],
    'fertile'   => ['bg' => '#e7deff', 'text' => '#6350a8',  'dot' => '#6350a8'],
    'normal'    => ['bg' => 'transparent', 'text' => '#22191b', 'dot' => 'transparent'],
];

$calendarData = $calendarData ?? [];

?>

<!-- ===== PAGE HEADER ===== -->
<section class="mb-6">
    <h1 class="text-4xl font-bold tracking-tight text-[#22191b]">Kalender</h1>
    <p class="text-[#544246] mt-1">Catat & lacak siklus menstruasimu.</p>
</section>

<!-- ===== MONTH NAVIGATOR + ADD BUTTON ===== -->
<div class="glass-card rounded-2xl p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <!-- Prev -->
        <button onclick="navigateMonth(<?= $prevMonth ?>, <?= $prevYear ?>)"
                class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-[#f5e4e7] transition-colors text-[#98415e]">
            <span class="material-symbols-outlined">chevron_left</span>
        </button>

        <!-- Month Title -->
        <h2 class="text-xl font-bold text-[#22191b]" id="month-title">
            <?= $monthNames[$currentMonth] ?> <?= $currentYear ?>
        </h2>

        <!-- Next -->
        <button onclick="navigateMonth(<?= $nextMonth ?>, <?= $nextYear ?>)"
                class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-[#f5e4e7] transition-colors text-[#98415e]">
            <span class="material-symbols-outlined">chevron_right</span>
        </button>
    </div>

    <!-- Day labels -->
    <div class="grid grid-cols-7 mb-2">
        <?php foreach (['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $d): ?>
        <div class="text-center text-xs font-bold text-[#867276] py-1"><?= $d ?></div>
        <?php endforeach; ?>
    </div>

    <!-- Calendar Grid -->
    <div class="grid grid-cols-7 gap-1" id="calendar-grid">
        <?php
        // Empty cells before 1st
        for ($i = 0; $i < $firstDay; $i++): ?>
        <div></div>
        <?php endfor; ?>

        <?php for ($day = 1; $day <= $daysInMonth; $day++):
            $dateStr  = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
            $dayData  = $calendarData[$dateStr] ?? ['type' => 'normal'];
            $type     = $dayData['type'] ?? 'normal';
            $colors   = $typeColors[$type] ?? $typeColors['normal'];
            $isToday  = ($dateStr === $today);
            $bgStyle  = $type !== 'normal' ? "background-color:{$colors['bg']};" : '';
            $textStyle = "color:{$colors['text']};";
            $todayRing = $isToday ? 'ring-2 ring-[#98415e] ring-offset-1' : '';
        ?>
        <button type="button"
                onclick="openDayModal('<?= $dateStr ?>')"
                class="aspect-square flex items-center justify-center rounded-xl text-sm font-semibold transition-all hover:opacity-80 active:scale-95 relative <?= $todayRing ?>"
                style="<?= $bgStyle . $textStyle ?>">
            <?= $day ?>
            <?php if ($type !== 'normal'): ?>
            <span class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full" style="background-color:<?= $colors['dot'] ?>;"></span>
            <?php endif; ?>
        </button>
        <?php endfor; ?>
    </div>

    <!-- Legend -->
    <div class="flex flex-wrap gap-4 mt-5 pt-4 border-t border-[#efdfe1]">
        <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#98415e]"></span><span class="text-xs text-[#544246]">Haid</span></div>
        <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#6350a8]"></span><span class="text-xs text-[#544246]">Masa Subur</span></div>
        <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-[#82533a]"></span><span class="text-xs text-[#544246]">Ovulasi</span></div>
    </div>
</div>

<!-- ===== ADD PERIOD BUTTON ===== -->
<button onclick="openAddModal()"
        class="w-full py-3.5 bg-[#98415e] text-white rounded-2xl font-bold hover:bg-[#7a2846] active:scale-95 transition-all flex items-center justify-center gap-2 mb-6">
    <span class="material-symbols-outlined text-xl">add_circle</span>
    Tambah Data Haid
</button>

<!-- ===== HISTORY LIST ===== -->
<?php if (!empty($cycles)): ?>
<section class="glass-card rounded-2xl p-5">
    <h2 class="text-base font-semibold text-[#22191b] mb-4">Riwayat Siklus</h2>
    <div class="space-y-3">
        <?php
        $bulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        foreach (array_slice((array)$cycles, 0, 10) as $cycle):
            $start = $cycle['start_date'] ?? '';
            $end   = $cycle['end_date'] ?? '';
            $ts    = $start ? strtotime($start) : null;
            $startFmt = $ts ? date('d', $ts) . ' ' . $bulan[(int)date('m',$ts)] . ' ' . date('Y', $ts) : '–';
            $duration = ($start && $end)
                ? (int)((strtotime($end) - strtotime($start)) / 86400) + 1 . ' hari'
                : '–';
        ?>
        <div class="flex items-center justify-between py-3 border-b border-[#efdfe1] last:border-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-[#ffd9e1] flex items-center justify-center text-[#98415e]">
                    <span class="material-symbols-outlined text-lg" style="font-variation-settings:'FILL' 1;">water_drop</span>
                </div>
                <div>
                    <p class="font-semibold text-sm text-[#22191b]"><?= htmlspecialchars($startFmt) ?></p>
                    <p class="text-xs text-[#544246]">Durasi: <?= htmlspecialchars($duration) ?></p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button onclick="openAddModal('<?= $cycle['start_date'] ?>', <?= (int)($cycle['id'] ?? 0) ?>, '<?= $cycle['end_date'] ?? '' ?>', '<?= addslashes($cycle['notes'] ?? '') ?>')"
                        class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-[#e7deff] text-[#6350a8] transition-colors"
                        title="Edit">
                    <span class="material-symbols-outlined text-base">edit</span>
                </button>
                <button onclick="deleteCycle(<?= (int)($cycle['id'] ?? 0) ?>)"
                        class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-[#ffdad6] text-[#ba1a1a] transition-colors"
                        title="Hapus">
                    <span class="material-symbols-outlined text-base">delete</span>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ===== MODAL: DAY DETAIL ===== -->
<div id="day-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
    <div class="bg-white rounded-3xl w-full max-w-sm shadow-2xl p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-[#22191b]" id="modal-date-label">Pilih Tanggal</h3>
            <button onclick="closeModal('day-modal')" class="w-8 h-8 rounded-full hover:bg-[#f5e4e7] flex items-center justify-center text-[#544246]">
                <span class="material-symbols-outlined text-sm">close</span>
            </button>
        </div>
        <p class="text-sm text-[#544246] mb-4" id="modal-day-type"></p>
        <script>
        function openDayModalAction() {
            const dateStr = document.getElementById('modal-date-input').value;
            const data    = window.CALENDAR_DATA[dateStr] || {};
            if (data.cycle_id) {
                // Sudah ada siklus — mode edit
                const cycles = <?= json_encode(array_values((array)($allCycles ?? [])), JSON_UNESCAPED_UNICODE) ?>;
                const cycle  = cycles.find(c => c.id == data.cycle_id);
                openAddModal(dateStr, data.cycle_id, cycle ? cycle.end_date : '', cycle ? (cycle.notes || '') : '');
            } else {
                openAddModal(dateStr);
            }
        }
        </script>
        <button onclick="openDayModalAction()"
                class="w-full py-3 bg-[#98415e] text-white rounded-2xl font-bold hover:bg-[#7a2846] transition-colors text-sm">
            Tambah / Edit Data Haid
        </button>
        <input type="hidden" id="modal-date-input"/>
    </div>
</div>

<!-- ===== MODAL: ADD PERIOD ===== -->
<div id="add-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/40 backdrop-blur-sm">
    <div class="bg-white rounded-3xl w-full max-w-sm shadow-2xl p-6">
        <div class="flex justify-between items-center mb-5">
            <h3 class="text-lg font-bold text-[#22191b]" id="add-modal-title">Tambah Data Haid</h3>
            <button onclick="closeModal('add-modal')" class="w-8 h-8 rounded-full hover:bg-[#f5e4e7] flex items-center justify-center">
                <span class="material-symbols-outlined text-sm text-[#544246]">close</span>
            </button>
        </div>

        <div class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Tanggal Mulai</label>
                <input type="date" id="period-start"
                       class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30"/>
            </div>
            <div>
                <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Tanggal Selesai</label>
                <input type="date" id="period-end"
                       class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30"/>
            </div>
            <div>
                <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Catatan</label>
                <textarea id="period-notes" rows="2"
                          class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 resize-none"
                          placeholder="Catatan tambahan..."></textarea>
            </div>
        </div>

        
        <!-- Hidden field for edit mode -->
        <input type="hidden" id="edit-cycle-id" value=""/>

        <button id="save-period-btn" onclick="savePeriod()"
                class="mt-5 w-full py-3 bg-[#98415e] text-white rounded-2xl font-bold hover:bg-[#7a2846] active:scale-95 transition-all disabled:opacity-50 text-sm">
            Simpan Data
        </button>
    </div>
</div>

<script src="/cycle-j/assets/js/calendar.js"></script>
<script>
// Initialize calendar data for JS
window.CALENDAR_DATA = <?= json_encode($calendarData, JSON_UNESCAPED_UNICODE) ?>;
window.CURRENT_MONTH = <?= $currentMonth ?>;
window.CURRENT_YEAR  = <?= $currentYear  ?>;

function openDayModal(dateStr) {
    const data  = window.CALENDAR_DATA[dateStr] || { type: 'normal' };
    const typeLabels = { period: 'Hari Haid', fertile: 'Masa Subur', ovulation: 'Ovulasi', normal: 'Hari Biasa', predicted: 'Estimasi Haid' };
    const parts = dateStr.split('-');
    const bulan = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const label = parseInt(parts[2]) + ' ' + bulan[parseInt(parts[1])] + ' ' + parts[0];
    document.getElementById('modal-date-label').textContent  = label;
    document.getElementById('modal-day-type').textContent    = typeLabels[data.type] || 'Hari Biasa';
    document.getElementById('modal-date-input').value        = dateStr;
    showModal('day-modal');
}

function openAddModal(prefillDate, cycleId, prefillEnd, prefillNotes) {
    closeModal('day-modal');
    const isEdit = !!cycleId;

    // Set mode judul & tombol
    document.getElementById('add-modal-title').textContent = isEdit ? 'Edit Data Haid' : 'Tambah Data Haid';
    document.getElementById('save-period-btn').textContent = isEdit ? 'Perbarui Data' : 'Simpan Data';

    // Set field nilai
    document.getElementById('period-start').value  = prefillDate  || '';
    document.getElementById('period-end').value    = prefillEnd   || '';
    document.getElementById('period-notes').value  = prefillNotes || '';
    document.getElementById('edit-cycle-id').value = cycleId      || '';

    // Tanggal mulai tidak bisa diubah saat edit
    document.getElementById('period-start').readOnly = isEdit;
    document.getElementById('period-start').style.opacity = isEdit ? '0.6' : '1';

    showModal('add-modal');
}

function showModal(id) {
    const m = document.getElementById(id);
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeModal(id) {
    const m = document.getElementById(id);
    m.classList.add('hidden');
    m.classList.remove('flex');
    // Reset form jika menutup add-modal
    if (id === 'add-modal') {
        document.getElementById('period-start').readOnly  = false;
        document.getElementById('period-start').style.opacity = '1';
        document.getElementById('period-start').value    = '';
        document.getElementById('period-end').value      = '';
        document.getElementById('period-notes').value    = '';
        document.getElementById('edit-cycle-id').value   = '';
        document.getElementById('add-modal-title').textContent  = 'Tambah Data Haid';
        document.getElementById('save-period-btn').textContent  = 'Simpan Data';
    }
}

async function savePeriod() {
    const start   = document.getElementById('period-start').value;
    const end     = document.getElementById('period-end').value;
    const notes   = document.getElementById('period-notes').value;
    const editId  = document.getElementById('edit-cycle-id').value;
    const isEdit  = !!editId;

    if (!start) { showError('Masukkan tanggal mulai.'); return; }

    const btn = document.getElementById('save-period-btn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';

    try {
        let res;
        if (isEdit) {
            // MODE EDIT — kirim ke /cycle/update
            res = await apiPost('/cycle/update', { id: editId, end_date: end, notes });
        } else {
            // MODE TAMBAH — kirim ke /cycle/store
            res = await apiPost('/cycle/store', { start_date: start, end_date: end, notes });
        }

        if (res.success) {
            showSuccess(isEdit ? 'Data haid berhasil diperbarui!' : 'Data haid berhasil disimpan!');
            setTimeout(() => location.reload(), 1500);
        } else {
            showError(res.message || 'Gagal menyimpan.');
            btn.disabled = false;
            btn.textContent = isEdit ? 'Perbarui Data' : 'Simpan Data';
        }
    } catch(e) {
        showError('Terjadi kesalahan: ' + e.message);
        btn.disabled = false;
        btn.textContent = isEdit ? 'Perbarui Data' : 'Simpan Data';
    }
}

async function deleteCycle(id) {
    const confirmed = await showConfirm('Data siklus akan dihapus permanen.', 'Hapus data ini?');
    if (!confirmed) return;

    try {
        const res = await apiPost('/cycle/delete', { id });
        if (res.success) {
            showSuccess('Data berhasil dihapus.');
            setTimeout(() => location.reload(), 1200);
        } else {
            showError(res.message || 'Gagal menghapus.');
        }
    } catch(e) {
        showError('Terjadi kesalahan.');
    }
}

async function navigateMonth(month, year) {
    window.location.href = `/cycle-j/calendar?month=${month}&year=${year}`;
}

// Close modal on backdrop click
['day-modal','add-modal'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) closeModal(id);
    });
});
</script>