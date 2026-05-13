<?php
/**
 * views/export/index.php
 * Static page with 3 PDF download options
 */

$activePage = 'export';
$pageTitle  = "Export Data – CycleJels";

$exportOptions = [
    [
        'type'    => 'cycle_history',
        'icon'    => 'water_drop',
        'iconBg'  => '#ffd9e1',
        'iconColor' => '#98415e',
        'title'   => 'Riwayat Siklus',
        'desc'    => 'Ekspor seluruh data siklus menstruasimu dalam format PDF yang rapi.',
        'badge'   => 'PDF',
        'badgeBg' => '#ffd9e1',
        'badgeColor' => '#98415e',
    ],
    [
        'type'    => 'mood_report',
        'icon'    => 'sentiment_satisfied',
        'iconBg'  => '#e7deff',
        'iconColor' => '#6350a8',
        'title'   => 'Laporan Mood',
        'desc'    => 'Unduh laporan suasana hati dan gejala bulanan secara lengkap.',
        'badge'   => 'PDF',
        'badgeBg' => '#e7deff',
        'badgeColor' => '#6350a8',
    ],
    [
        'type'    => 'statistics_report',
        'icon'    => 'leaderboard',
        'iconBg'  => '#ffdbca',
        'iconColor' => '#82533a',
        'title'   => 'Laporan Statistik',
        'desc'    => 'Ekspor analisis lengkap pola siklus dan statistik kesehatanmu.',
        'badge'   => 'PDF',
        'badgeBg' => '#ffdbca',
        'badgeColor' => '#82533a',
    ],
];

?>

<!-- ===== HEADER ===== -->
<section class="mb-8">
    <h1 class="text-4xl font-bold tracking-tight text-[#22191b]">Export Data</h1>
    <p class="text-[#544246] mt-1">Unduh datamu sebagai laporan PDF yang siap cetak.</p>
</section>

<!-- ===== EXPORT CARDS ===== -->
<div class="space-y-4 mb-8">
    <?php foreach ($exportOptions as $opt): ?>
    <div class="glass-card rounded-2xl p-6 flex items-start gap-5">

        <!-- Icon -->
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center flex-shrink-0"
             style="background-color:<?= $opt['iconBg'] ?>">
            <span class="material-symbols-outlined text-2xl" style="color:<?= $opt['iconColor'] ?>;font-variation-settings:'FILL' 1;">
                <?= $opt['icon'] ?>
            </span>
        </div>

        <!-- Info -->
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-1">
                <h3 class="text-base font-bold text-[#22191b]"><?= htmlspecialchars($opt['title']) ?></h3>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                      style="background-color:<?= $opt['badgeBg'] ?>;color:<?= $opt['badgeColor'] ?>">
                    <?= $opt['badge'] ?>
                </span>
            </div>
            <p class="text-sm text-[#544246] mb-4"><?= htmlspecialchars($opt['desc']) ?></p>

            <!-- Download Form -->
            <form method="POST" action="/cycle-j/export/download"
                  onsubmit="startDownload(event, this, '<?= $opt['type'] ?>')"
                  class="flex items-center gap-3 flex-wrap">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>"/>
                <input type="hidden" name="type" value="<?= $opt['type'] ?>"/>

                <!-- Date range (optional) -->
                <div class="flex items-center gap-2 text-sm text-[#544246]">
                    <input type="date" name="date_from"
                           class="rounded-xl border border-[#d9c0c5] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"/>
                    <span class="text-[#867276]">–</span>
                    <input type="date" name="date_to"
                           class="rounded-xl border border-[#d9c0c5] px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"/>
                </div>

                <button type="submit"
                        class="export-btn px-5 py-2.5 rounded-full text-sm font-bold text-white transition-all hover:opacity-90 active:scale-95 disabled:opacity-50 flex items-center gap-2"
                        style="background-color:<?= $opt['iconColor'] ?>">
                    <span class="material-symbols-outlined text-base btn-icon">download</span>
                    <span class="btn-text">Unduh PDF</span>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ===== INFO CARD ===== -->
<div class="glass-card rounded-2xl p-5 flex items-start gap-4">
    <span class="material-symbols-outlined text-[#6350a8] mt-0.5 flex-shrink-0" style="font-variation-settings:'FILL' 1;">info</span>
    <div>
        <h3 class="text-sm font-bold text-[#22191b] mb-1">Tentang Ekspor Data</h3>
        <ul class="text-sm text-[#544246] space-y-1">
            <li>• File PDF dihasilkan langsung dari datamu yang tersimpan.</li>
            <li>• Kosongkan rentang tanggal untuk mengekspor semua data.</li>
            <li>• Proses download membutuhkan beberapa detik.</li>
            <li>• Data ini bersifat pribadi dan hanya bisa diakses olehmu.</li>
        </ul>
    </div>
</div>

<!-- Spinner overlay -->
<div id="export-spinner" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 backdrop-blur-sm">
    <div class="bg-white rounded-3xl p-8 flex flex-col items-center gap-4 shadow-2xl">
        <div class="w-14 h-14 border-4 border-[#ffd9e1] border-t-[#98415e] rounded-full animate-spin"></div>
        <p class="text-base font-semibold text-[#22191b]">Membuat PDF...</p>
        <p class="text-sm text-[#544246]">Harap tunggu sebentar.</p>
    </div>
</div>

<script>
function startDownload(e, form, type) {
    e.preventDefault();

    const spinner = document.getElementById('export-spinner');
    const btn = form.querySelector('.export-btn');
    const icon = btn.querySelector('.btn-icon');
    const text = btn.querySelector('.btn-text');

    // Show loading
    spinner.classList.remove('hidden');
    spinner.classList.add('flex');
    btn.disabled = true;
    icon.textContent = 'autorenew';
    icon.classList.add('animate-spin');
    text.textContent = 'Memproses...';

    // Submit form natively for file download
    const tempForm = document.createElement('form');
    tempForm.method = 'POST';
    tempForm.action = form.action;
    tempForm.style.display = 'none';

    const formData = new FormData(form);
    formData.forEach((value, key) => {
        const input = document.createElement('input');
        input.type  = 'hidden';
        input.name  = key;
        input.value = value;
        tempForm.appendChild(input);
    });

    document.body.appendChild(tempForm);
    tempForm.submit();
    document.body.removeChild(tempForm);

    // Hide spinner & show success after delay
    setTimeout(() => {
        spinner.classList.add('hidden');
        spinner.classList.remove('flex');
        btn.disabled = false;
        icon.textContent = 'download';
        icon.classList.remove('animate-spin');
        text.textContent = 'Unduh PDF';

        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'PDF berhasil diunduh ke perangkatmu.',
            confirmButtonColor: '#98415e',
            timer: 3000,
            timerProgressBar: true
        });
    }, 3500);
}
</script>

