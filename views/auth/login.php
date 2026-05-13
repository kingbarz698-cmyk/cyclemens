<?php
// views/auth/login.php
// Variables from controller: $csrf_token, $flash (array|null), $pageTitle
?>

<!-- Flash Message -->
<?php if ($flash): ?>
<div class="fixed top-4 left-1/2 -translate-x-1/2 z-50 w-full max-w-sm px-4">
    <?php
    $fc = $flash['type'] === 'success'
        ? 'bg-secondary-fixed/90 text-on-secondary-container'
        : 'bg-error-container/90 text-on-error-container';
    $fi = $flash['type'] === 'success' ? 'check_circle' : 'error';
    ?>
    <div class="px-4 py-3 rounded-2xl flex items-center gap-2 text-body-sm shadow-lg backdrop-blur-sm fade-in <?= $fc ?>">
        <span class="material-symbols-outlined text-[18px]"><?= $fi ?></span>
        <?= htmlspecialchars($flash['message']) ?>
    </div>
</div>
<?php endif; ?>

<!-- ===== MOBILE (<768px) ===== -->
<div class="md:hidden min-h-screen flex flex-col items-center justify-center px-6 py-10 bg-gradient-to-b from-surface-container-low to-white">

    <div class="w-full max-w-sm">
        <!-- Brand -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary-container text-on-primary-container mb-3 shadow-md">
                <span class="material-symbols-outlined" style="font-size:32px;font-variation-settings:'FILL' 1">bedtime</span>
            </div>
            <h1 class="text-headline-md font-bold text-primary">CycleJels</h1>
            <p class="text-body-sm text-on-surface-variant mt-1">Selamat Datang 👋 Masuk untuk melanjutkan</p>
        </div>

        <!-- Card -->
        <div class="glass-panel rounded-3xl p-6">
            <form action="<?= APP_URL ?>/login" method="POST" class="space-y-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <!-- Email -->
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">mail</span>
                    <input type="email" name="email" placeholder="Email" required autocomplete="email"
                           class="w-full pl-11 pr-4 py-3 bg-surface-container rounded-xl text-body-md text-on-surface border border-transparent transition-all duration-200"/>
                </div>

                <!-- Password -->
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">lock</span>
                    <input type="password" name="password" id="pwd_m" placeholder="Password" required autocomplete="current-password"
                           class="w-full pl-11 pr-11 py-3 bg-surface-container rounded-xl text-body-md text-on-surface border border-transparent transition-all duration-200"/>
                    <button type="button" onclick="togglePwd('pwd_m',this)"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors">
                        <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                    </button>
                </div>

                <!-- Forgot -->
                <div class="text-right">
                    <a href="<?= APP_URL ?>/forgot-password" class="text-body-sm font-semibold text-primary hover:underline">Lupa Password?</a>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary w-full py-3.5 rounded-full text-body-md font-semibold">
                    Masuk
                </button>
            </form>
        </div>

        <p class="mt-5 text-center text-body-sm text-on-surface-variant">
            Belum punya akun?
            <a href="<?= APP_URL ?>/register" class="font-semibold text-primary hover:underline">Daftar sekarang</a>
        </p>
    </div>
</div>

<!-- ===== DESKTOP (≥768px) ===== -->
<div class="hidden md:flex min-h-screen items-center justify-center bg-background relative overflow-hidden">
    <!-- Ambient blobs -->
    <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-primary-container/30 blur-[100px] pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-24 w-[30rem] h-[30rem] rounded-full bg-secondary-container/20 blur-[120px] pointer-events-none"></div>

    <main class="relative z-10 w-full max-w-md px-6">
        <!-- Card -->
        <div class="glass-panel rounded-3xl p-10">
            <div class="text-center mb-8">
                <h1 class="text-display-lg font-bold text-primary">CycleJels</h1>
                <p class="text-body-lg text-on-surface-variant mt-1">Welcome back to your sanctuary.</p>
            </div>

            <form action="<?= APP_URL ?>/login" method="POST" class="space-y-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <!-- Email -->
                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Email</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">mail</span>
                        <input type="email" name="email" placeholder="hello@example.com" required autocomplete="email"
                               class="w-full pl-12 pr-4 py-3.5 bg-surface-container rounded-xl text-body-md text-on-surface border border-transparent transition-all duration-200"/>
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">lock</span>
                        <input type="password" name="password" id="pwd_d" placeholder="••••••••" required autocomplete="current-password"
                               class="w-full pl-12 pr-12 py-3.5 bg-surface-container rounded-xl text-body-md text-on-surface border border-transparent transition-all duration-200"/>
                        <button type="button" onclick="togglePwd('pwd_d',this)"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-outline-variant hover:text-on-surface transition-colors">
                            <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                        </button>
                    </div>
                </div>

                <!-- Forgot -->
                <div class="text-right -mt-2">
                    <a href="<?= APP_URL ?>/forgot-password" class="text-body-sm text-secondary hover:text-primary transition-colors font-medium">Forgot Password?</a>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary w-full py-4 rounded-full text-headline-sm font-semibold flex items-center justify-center gap-2 mt-2">
                    Masuk
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
            </form>

            <p class="mt-6 text-center text-body-sm text-on-surface-variant">
                Belum punya akun?
                <a href="<?= APP_URL ?>/register" class="font-semibold text-primary hover:underline">Daftar sekarang</a>
            </p>
        </div>
    </main>
</div>

<script>
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('.material-symbols-outlined');
    if (input.type === 'password') {
        input.type   = 'text';
        icon.textContent = 'visibility';
    } else {
        input.type   = 'password';
        icon.textContent = 'visibility_off';
    }
}
</script>
