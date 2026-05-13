<?php // views/auth/forgot-password.php ?>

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

<div class="min-h-screen flex items-center justify-center px-6 py-10 bg-gradient-to-b from-surface-container-low to-white md:bg-background">
    <div class="w-full max-w-md">

        <!-- Back link -->
        <a href="<?= APP_URL ?>/login" class="inline-flex items-center gap-1 text-body-sm text-on-surface-variant hover:text-primary mb-6 transition-colors">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali ke login
        </a>

        <div class="glass-panel rounded-3xl p-8 md:p-10">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-secondary-fixed text-on-secondary-container mb-4">
                    <span class="material-symbols-outlined" style="font-size:32px">key</span>
                </div>
                <h1 class="text-headline-md font-bold text-on-surface">Lupa Password?</h1>
                <p class="text-body-sm text-on-surface-variant mt-2 leading-relaxed">
                    Masukkan email terdaftarmu. Kami akan mengirimkan link untuk mereset password.
                </p>
            </div>

            <form action="<?= APP_URL ?>/forgot-password" method="POST" class="space-y-4" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="space-y-1">
                    <label class="text-body-sm font-semibold text-on-surface-variant ml-1">Alamat Email</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline-variant text-[20px] pointer-events-none">mail</span>
                        <input type="email" name="email" placeholder="hello@example.com" required autocomplete="email"
                               class="w-full pl-12 pr-4 py-3.5 bg-surface-container rounded-xl text-body-md border border-transparent transition-all"/>
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full py-4 rounded-full text-headline-sm font-semibold flex items-center justify-center gap-2 mt-2">
                    <span class="material-symbols-outlined text-[20px]">send</span>
                    Kirim Link Reset
                </button>
            </form>
        </div>
    </div>
</div>
