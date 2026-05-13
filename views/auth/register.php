<?php // views/auth/register.php ?>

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

<!-- MOBILE -->
<div class="md:hidden min-h-screen flex flex-col items-center justify-center px-6 py-10 bg-gradient-to-b from-surface-container-low to-white">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary-container text-on-primary-container mb-3 shadow-md">
                <span class="material-symbols-outlined" style="font-size:32px;font-variation-settings:'FILL' 1">favorite</span>
            </div>
            <h1 class="text-headline-md font-bold text-primary">Buat Akun</h1>
            <p class="text-body-sm text-on-surface-variant mt-1">Bergabung dengan CycleJels hari ini</p>
        </div>

        <div class="glass-panel rounded-3xl p-6">
            <form action="<?= APP_URL ?>/register" method="POST" class="space-y-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <!-- Name -->
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">person</span>
                    <input type="text" name="name" placeholder="Nama lengkap" required minlength="2" autocomplete="name"
                           class="w-full pl-11 pr-4 py-3 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                </div>

                <!-- Email -->
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">mail</span>
                    <input type="email" name="email" placeholder="Email" required autocomplete="email"
                           class="w-full pl-11 pr-4 py-3 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                </div>

                <!-- Password -->
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">lock</span>
                    <input type="password" name="password" id="pwd_m" placeholder="Password (min 8 karakter)" required minlength="8"
                           class="w-full pl-11 pr-11 py-3 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                    <button type="button" onclick="togglePwd('pwd_m',this)"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors">
                        <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                    </button>
                </div>

                <!-- Password Confirm -->
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">lock_reset</span>
                    <input type="password" name="password_confirmation" id="cpwd_m" placeholder="Konfirmasi password" required
                           class="w-full pl-11 pr-11 py-3 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                    <button type="button" onclick="togglePwd('cpwd_m',this)"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors">
                        <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                    </button>
                </div>

                <button type="submit" class="btn-primary w-full py-3.5 rounded-full text-body-md font-semibold mt-2">
                    Daftar Sekarang
                </button>
            </form>
        </div>

        <p class="mt-5 text-center text-body-sm text-on-surface-variant">
            Sudah punya akun?
            <a href="<?= APP_URL ?>/login" class="font-semibold text-primary hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>

<!-- DESKTOP -->
<div class="hidden md:flex min-h-screen items-center justify-center bg-background relative overflow-hidden">
    <div class="absolute -top-32 -right-24 w-96 h-96 rounded-full bg-primary-container/25 blur-[100px] pointer-events-none"></div>
    <div class="absolute -bottom-32 -left-24 w-[30rem] h-[30rem] rounded-full bg-secondary-container/15 blur-[120px] pointer-events-none"></div>

    <main class="relative z-10 w-full max-w-md px-6">
        <div class="glass-panel rounded-3xl p-10">
            <div class="text-center mb-8">
                <h1 class="text-headline-lg font-bold text-primary">Buat Akun Baru</h1>
                <p class="text-body-md text-on-surface-variant mt-1">Mulai perjalanan mengenal tubuhmu</p>
            </div>

            <form action="<?= APP_URL ?>/register" method="POST" class="space-y-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Nama Lengkap</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">person</span>
                        <input type="text" name="name" placeholder="Sarah Amelia" required minlength="2" autocomplete="name"
                               class="w-full pl-12 pr-4 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Email</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">mail</span>
                        <input type="email" name="email" placeholder="hello@example.com" required autocomplete="email"
                               class="w-full pl-12 pr-4 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">lock</span>
                        <input type="password" name="password" id="pwd_d" placeholder="Min. 8 karakter" required minlength="8"
                               class="w-full pl-12 pr-12 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                        <button type="button" onclick="togglePwd('pwd_d',this)"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-outline-variant hover:text-on-surface transition-colors">
                            <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                        </button>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Konfirmasi Password</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">lock_reset</span>
                        <input type="password" name="password_confirmation" id="cpwd_d" placeholder="Ulangi password" required
                               class="w-full pl-12 pr-12 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                        <button type="button" onclick="togglePwd('cpwd_d',this)"
                                class="absolute right-4 top-1/2 -translate-y-1/2 text-outline-variant hover:text-on-surface transition-colors">
                            <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full py-4 rounded-full text-headline-sm font-semibold flex items-center justify-center gap-2 mt-2">
                    Buat Akun
                    <span class="material-symbols-outlined text-[20px]">arrow_forward</span>
                </button>
            </form>

            <p class="mt-6 text-center text-body-sm text-on-surface-variant">
                Sudah punya akun?
                <a href="<?= APP_URL ?>/login" class="font-semibold text-primary hover:underline">Masuk di sini</a>
            </p>
        </div>
    </main>
</div>

<script>
function togglePwd(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('.material-symbols-outlined');
    input.type = input.type === 'password' ? 'text' : 'password';
    icon.textContent = input.type === 'password' ? 'visibility_off' : 'visibility';
}
</script>
