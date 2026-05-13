<?php // views/auth/reset-password.php ?>

<?php if ($flash ?? null): ?>
<div class="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-full max-w-sm px-4">
    <?php
    $fc = ($flash['type'] ?? '') === 'success'
        ? 'bg-secondary-fixed/90 text-on-secondary-container'
        : 'bg-error-container/90 text-on-error-container';
    $fi = ($flash['type'] ?? '') === 'success' ? 'check_circle' : 'error';
    ?>
    <div class="px-4 py-3 rounded-2xl flex items-center gap-2 text-body-sm shadow-lg backdrop-blur-sm fade-in <?= $fc ?>">
        <span class="material-symbols-outlined text-[18px]"><?= $fi ?></span>
        <?= htmlspecialchars($flash['message'] ?? '') ?>
    </div>
</div>
<?php endif; ?>

<div class="min-h-screen flex items-center justify-center px-6 py-10 bg-gradient-to-b from-surface-container-low to-white md:bg-background">
    <div class="w-full max-w-md">
        <div class="glass-panel rounded-3xl p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary-container text-on-primary-container mb-4">
                    <span class="material-symbols-outlined" style="font-size:32px;font-variation-settings:'FILL' 1">lock_reset</span>
                </div>
                <h1 class="text-headline-md font-bold text-on-surface">Reset Password</h1>
                <p class="text-body-sm text-on-surface-variant mt-2">Buat password baru untuk akunmu</p>
            </div>

            <form action="<?= APP_URL ?>/reset-password" method="POST" class="space-y-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="token"      value="<?= htmlspecialchars($token ?? '') ?>">

                <!-- Password baru -->
                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Password Baru</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">lock</span>
                        <input type="password" name="password" id="pwd_new" placeholder="Min. 8 karakter" required minlength="8"
                               class="w-full pl-12 pr-12 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                        <button type="button" onclick="togglePwd('pwd_new',this)"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-outline-variant hover:text-on-surface transition-colors">
                            <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                        </button>
                    </div>
                </div>

                <!-- Konfirmasi -->
                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Konfirmasi Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">lock_reset</span>
                        <input type="password" name="password_confirmation" id="pwd_conf" placeholder="Ulangi password baru" required
                               class="w-full pl-12 pr-12 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                        <button type="button" onclick="togglePwd('pwd_conf',this)"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-outline-variant hover:text-on-surface transition-colors">
                            <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full py-4 rounded-full text-headline-sm font-semibold flex items-center justify-center gap-2 mt-2">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('.material-symbols-outlined');
    input.type = input.type === 'password' ? 'text' : 'password';
    icon.textContent = input.type === 'password' ? 'visibility_off' : 'visibility';
}
</script>
