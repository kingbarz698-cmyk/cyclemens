<?php
/**
 * views/profile/index.php
 * Requires: $user (array), $activityLogs (array, max 10)
 */

$activePage = 'profile';
$pageTitle  = "Profil – CycleJels";

$user         = $user         ?? [];
$activityLogs = $activityLogs ?? [];

$avatarUrl = !empty($user['avatar'])
    ? '/cycle-j/uploads/avatars/' . htmlspecialchars($user['avatar'])
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['name'] ?? 'User') . '&background=ffd9e1&color=98415e&size=200';

// Format date Indonesia
$bulanNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
function fmtDateLong(?string $d, array $bn): string {
    if (!$d) return '–';
    $ts = strtotime($d);
    return date('d', $ts) . ' ' . $bn[(int)date('m',$ts)] . ' ' . date('Y', $ts);
}
function fmtDatetime(?string $d, array $bn): string {
    if (!$d) return '–';
    $ts = strtotime($d);
    return date('d', $ts) . ' ' . $bn[(int)date('m',$ts)] . ' ' . date('Y', $ts) . ', ' . date('H:i', $ts);
}

// Activity log icon map
$activityIcons = [
    'login'         => ['icon' => 'login',          'color' => '#6350a8', 'bg' => '#e7deff'],
    'logout'        => ['icon' => 'logout',         'color' => '#544246', 'bg' => '#efdfe1'],
    'export'        => ['icon' => 'download',       'color' => '#82533a', 'bg' => '#ffdbca'],
    'password'      => ['icon' => 'key',            'color' => '#98415e', 'bg' => '#ffd9e1'],
    'cycle_add'     => ['icon' => 'add_circle',     'color' => '#98415e', 'bg' => '#ffd9e1'],
    'cycle_delete'  => ['icon' => 'delete',         'color' => '#ba1a1a', 'bg' => '#ffdad6'],
    'profile_update'=> ['icon' => 'manage_accounts','color' => '#6350a8', 'bg' => '#e7deff'],
    'default'       => ['icon' => 'history',        'color' => '#544246', 'bg' => '#efdfe1'],
];

?>

<!-- ===== PROFILE HERO ===== -->
<section class="mb-6">
    <h1 class="text-4xl font-bold tracking-tight text-[#22191b] mb-6">Pengaturan Akun</h1>

    <!-- Card -->
    <div class="glass-card rounded-2xl p-6 flex flex-col sm:flex-row gap-6 items-center sm:items-start">
        <!-- Avatar -->
        <div class="relative flex-shrink-0">
            <img id="avatar-preview" src="<?= $avatarUrl ?>" alt="Avatar"
                 class="w-24 h-24 rounded-full object-cover border-4 border-[#ffd9e1] shadow-md"/>
            <label for="avatar-input"
                   class="absolute bottom-0 right-0 w-8 h-8 bg-[#98415e] rounded-full flex items-center justify-center cursor-pointer hover:bg-[#7a2846] transition-colors shadow-md">
                <span class="material-symbols-outlined text-white text-base" style="font-variation-settings:'FILL' 1;">edit</span>
            </label>
            <input type="file" id="avatar-input" accept="image/*" class="hidden" onchange="previewAvatar(this)"/>
        </div>

        <!-- Basic Info -->
        <div class="flex-1 text-center sm:text-left">
            <h2 class="text-2xl font-bold text-[#22191b]"><?= htmlspecialchars($user['name'] ?? 'Nama User') ?></h2>
            <p class="text-[#544246]"><?= htmlspecialchars($user['email'] ?? '') ?></p>
            <p class="text-sm text-[#867276] mt-1">
                Bergabung sejak <?= fmtDateLong($user['created_at'] ?? null, $bulanNames) ?>
            </p>
            <div class="flex gap-3 mt-4 justify-center sm:justify-start">
                <div class="text-center px-4 py-2 bg-[#ffd9e1] rounded-xl">
                    <p class="text-lg font-bold text-[#98415e]"><?= (int)($user['days_logged'] ?? 0) ?></p>
                    <p class="text-xs text-[#544246]">Hari Dicatat</p>
                </div>
                <div class="text-center px-4 py-2 bg-[#e7deff] rounded-xl">
                    <p class="text-lg font-bold text-[#6350a8]"><?= (int)($user['cycle_length_avg'] ?? 28) ?></p>
                    <p class="text-xs text-[#544246]">Rata Siklus</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== TABS ===== -->
<div class="glass-card rounded-2xl overflow-hidden mb-6">
    <!-- Tab Headers -->
    <div class="flex border-b border-[#efdfe1]">
        <?php
        $tabs = [
            ['id' => 'tab-account',  'label' => 'Informasi Akun'],
            ['id' => 'tab-password', 'label' => 'Ubah Password'],
            ['id' => 'tab-activity', 'label' => 'Log Aktivitas'],
        ];
        foreach ($tabs as $i => $tab):
            $active = $i === 0;
        ?>
        <button type="button"
                data-tab="<?= $tab['id'] ?>"
                onclick="switchTab('<?= $tab['id'] ?>')"
                class="tab-btn flex-1 py-4 text-sm font-bold transition-all duration-200 border-b-2 <?= $active ? 'border-[#98415e] text-[#98415e] bg-[#fff0f2]' : 'border-transparent text-[#544246] hover:text-[#98415e]' ?>">
            <?= $tab['label'] ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Tab Content -->
    <div class="p-6">

        <!-- ===== TAB 1: Account Info ===== -->
        <div id="tab-account" class="tab-panel">
            <form id="profile-form" onsubmit="updateProfile(event)" class="space-y-5">

                <!-- Avatar upload (hidden, triggered from hero) -->
                <div class="p-4 bg-[#fff0f2] rounded-xl border border-[#ffd9e1] flex items-center gap-4">
                    <img id="form-avatar-preview" src="<?= $avatarUrl ?>" alt="Avatar" class="w-12 h-12 rounded-full object-cover"/>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-[#22191b]">Foto Profil</p>
                        <p class="text-xs text-[#544246]">Klik ikon edit di atas untuk mengganti foto.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Nama Lengkap</label>
                    <input type="text" name="name"
                           value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                           class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"
                           placeholder="Nama lengkapmu"/>
                    <p class="field-error text-xs text-red-600 mt-1 hidden" id="err-name"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Email</label>
                    <input type="email" name="email"
                           value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                           class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"
                           placeholder="alamat@email.com"/>
                    <p class="field-error text-xs text-red-600 mt-1 hidden" id="err-email"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Tanggal Lahir</label>
                    <input type="date" name="birth_date"
                           value="<?= htmlspecialchars($user['date_of_birth'] ?? '') ?>"
                           class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"/>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Rata-rata Panjang Siklus (hari)</label>
                    <input type="number" name="avg_cycle" min="20" max="45"
                           value="<?= (int)($user['cycle_length_avg'] ?? 28) ?>"
                           class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"/>
                    <p class="text-xs text-[#867276] mt-1">Biasanya antara 21–35 hari.</p>
                </div>

                <button type="submit" id="profile-save-btn"
                        class="w-full py-3.5 bg-[#98415e] text-white rounded-2xl font-bold hover:bg-[#7a2846] active:scale-95 transition-all disabled:opacity-50 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1;">save</span>
                    Simpan Perubahan
                </button>
            </form>
        </div>

        <!-- ===== TAB 2: Change Password ===== -->
        <div id="tab-password" class="tab-panel hidden">
            <form id="password-form" onsubmit="changePassword(event)" class="space-y-5">

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Password Saat Ini</label>
                    <div class="relative">
                        <input type="password" name="old_password" id="old_password"
                               class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 pr-12 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"
                               placeholder="••••••••"/>
                        <button type="button" onclick="togglePwd('old_password')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#867276] hover:text-[#98415e]">
                            <span class="material-symbols-outlined text-lg">visibility</span>
                        </button>
                    </div>
                    <p class="field-error text-xs text-red-600 mt-1 hidden" id="err-old_password"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Password Baru</label>
                    <div class="relative">
                        <input type="password" name="new_password" id="new_password"
                               class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 pr-12 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"
                               placeholder="Min 8 karakter"/>
                        <button type="button" onclick="togglePwd('new_password')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#867276] hover:text-[#98415e]">
                            <span class="material-symbols-outlined text-lg">visibility</span>
                        </button>
                    </div>
                    <p class="field-error text-xs text-red-600 mt-1 hidden" id="err-new_password"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#544246] mb-1.5 uppercase tracking-wide">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <input type="password" name="confirm_password" id="confirm_password"
                               class="w-full rounded-xl border border-[#d9c0c5] px-4 py-3 pr-12 text-sm focus:outline-none focus:ring-2 focus:ring-[#98415e]/30 bg-white"
                               placeholder="Ulangi password baru"/>
                        <button type="button" onclick="togglePwd('confirm_password')"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#867276] hover:text-[#98415e]">
                            <span class="material-symbols-outlined text-lg">visibility</span>
                        </button>
                    </div>
                    <p class="field-error text-xs text-red-600 mt-1 hidden" id="err-confirm_password"></p>
                </div>

                <button type="submit" id="pwd-save-btn"
                        class="w-full py-3.5 bg-[#6350a8] text-white rounded-2xl font-bold hover:bg-[#4b388e] active:scale-95 transition-all disabled:opacity-50 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1;">lock_reset</span>
                    Ubah Password
                </button>
            </form>
        </div>

        <!-- ===== TAB 3: Activity Log ===== -->
        <div id="tab-activity" class="tab-panel hidden">
            <?php if (empty($activityLogs)): ?>
            <div class="text-center py-12 text-[#544246]">
                <span class="material-symbols-outlined text-4xl text-[#d9c0c5] mb-3 block">history</span>
                <p class="font-medium">Belum ada aktivitas.</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto -mx-2">
                <table class="w-full text-sm min-w-[480px]">
                    <thead>
                        <tr class="border-b border-[#efdfe1]">
                            <th class="text-left py-3 px-2 text-xs font-bold text-[#867276] uppercase tracking-wide">Aktivitas</th>
                            <th class="text-left py-3 px-2 text-xs font-bold text-[#867276] uppercase tracking-wide">Perangkat</th>
                            <th class="text-left py-3 px-2 text-xs font-bold text-[#867276] uppercase tracking-wide">IP</th>
                            <th class="text-left py-3 px-2 text-xs font-bold text-[#867276] uppercase tracking-wide">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#efdfe1]">
                        <?php foreach ((array)$activityLogs as $log):
                            $type   = $log['action_type'] ?? 'default';
                            $meta   = $activityIcons[$type] ?? $activityIcons['default'];
                            $label  = $log['description'] ?? ucfirst(str_replace('_', ' ', $type));
                        ?>
                        <tr class="hover:bg-[#fff0f2] transition-colors">
                            <td class="py-3 px-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                                          style="background-color:<?= $meta['bg'] ?>">
                                        <span class="material-symbols-outlined text-sm" style="color:<?= $meta['color'] ?>;font-variation-settings:'FILL' 1;"><?= $meta['icon'] ?></span>
                                    </span>
                                    <span class="font-medium text-[#22191b] text-xs leading-tight"><?= htmlspecialchars($label) ?></span>
                                </div>
                            </td>
                            <td class="py-3 px-2 text-xs text-[#544246]"><?= htmlspecialchars($log['device'] ?? '–') ?></td>
                            <td class="py-3 px-2 text-xs text-[#544246] font-mono"><?= htmlspecialchars($log['ip_address'] ?? '–') ?></td>
                            <td class="py-3 px-2 text-xs text-[#867276] whitespace-nowrap"><?= fmtDatetime($log['created_at'] ?? null, $bulanNames) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- ===== DANGER ZONE ===== -->
<div class="glass-card rounded-2xl p-5 border border-[#ffdad6]">
    <h3 class="text-sm font-bold text-[#ba1a1a] mb-2">Zona Berbahaya</h3>
    <p class="text-xs text-[#544246] mb-4">Menghapus akun bersifat permanen dan tidak dapat dibatalkan.</p>
    <a href="/cycle-j/logout"
       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border-2 border-[#d9c0c5] text-[#544246] text-sm font-bold hover:border-[#ba1a1a] hover:text-[#ba1a1a] transition-all">
        <span class="material-symbols-outlined text-base">logout</span>
        Logout
    </a>
</div>

<script>
// ===== TAB SWITCHING =====
function switchTab(tabId) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('border-[#98415e]', 'text-[#98415e]', 'bg-[#fff0f2]');
        b.classList.add('border-transparent', 'text-[#544246]');
    });
    document.getElementById(tabId).classList.remove('hidden');
    const btn = document.querySelector(`[data-tab="${tabId}"]`);
    btn.classList.add('border-[#98415e]', 'text-[#98415e]', 'bg-[#fff0f2]');
    btn.classList.remove('border-transparent', 'text-[#544246]');
}

// ===== AVATAR PREVIEW =====
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('avatar-preview').src = e.target.result;
            document.getElementById('form-avatar-preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// ===== PASSWORD TOGGLE =====
function togglePwd(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
}

// ===== CLEAR ERRORS =====
function clearErrors() {
    document.querySelectorAll('.field-error').forEach(el => {
        el.classList.add('hidden');
        el.textContent = '';
    });
    document.querySelectorAll('input').forEach(el => {
        el.classList.remove('border-red-400', 'bg-red-50');
    });
}

function showFieldError(field, msg) {
    const err = document.getElementById('err-' + field);
    if (err) { err.textContent = msg; err.classList.remove('hidden'); }
    const input = document.querySelector(`[name="${field}"]`);
    if (input) input.classList.add('border-red-400', 'bg-red-50');
}

// ===== UPDATE PROFILE =====
async function updateProfile(e) {
    e.preventDefault();
    clearErrors();
    const btn = document.getElementById('profile-save-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">autorenew</span> Menyimpan...';

    try {
        const form = document.getElementById('profile-form');
        const fd   = new FormData(form);

        // Include avatar file if selected
        const avatarFile = document.getElementById('avatar-input').files[0];
        if (avatarFile) fd.append('avatar', avatarFile);
        fd.append('csrf_token', getCSRF());

        const res = await fetch('/cycle-j/profile/update', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': getCSRF() },
            body: fd
        });
        const data = await res.json();

        if (data.success) {
            showSuccess('Profil berhasil diperbarui!');
        } else {
            if (data.errors) {
                Object.entries(data.errors).forEach(([field, msg]) => showFieldError(field, msg));
            }
            showError(data.message || 'Gagal menyimpan profil.');
        }
    } catch(err) {
        showError('Terjadi kesalahan. Coba lagi.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-base" style="font-variation-settings:\'FILL\' 1;">save</span> Simpan Perubahan';
    }
}

// ===== CHANGE PASSWORD =====
async function changePassword(e) {
    e.preventDefault();
    clearErrors();
    const btn = document.getElementById('pwd-save-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-base animate-spin">autorenew</span> Mengubah...';

    try {
        const old_password     = document.querySelector('[name="old_password"]').value;
        const new_password     = document.querySelector('[name="new_password"]').value;
        const confirm_password = document.querySelector('[name="confirm_password"]').value;

        const res  = await apiPost('/profile/password', { old_password, new_password, confirm_password });

        if (res.success) {
            showSuccess('Password berhasil diubah!');
            document.getElementById('password-form').reset();
        } else {
            if (res.errors) {
                Object.entries(res.errors).forEach(([field, msg]) => showFieldError(field, msg));
            }
            showError(res.message || 'Gagal mengubah password.');
        }
    } catch(err) {
        showError('Terjadi kesalahan. Coba lagi.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-base" style="font-variation-settings:\'FILL\' 1;">lock_reset</span> Ubah Password';
    }
}
</script>

