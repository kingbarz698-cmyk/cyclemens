<?php
// views/auth/splash.php
// Variables: none required
?>
<div class="min-h-screen relative overflow-hidden flex flex-col">

    <!-- ===== MOBILE VIEW (<768px) ===== -->
    <div class="md:hidden flex flex-col items-center justify-between min-h-screen p-6 bg-splash-gradient relative">
        <!-- Decorative blobs -->
        <div class="absolute top-0 right-0 w-64 h-64 bg-primary-fixed-dim/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/4 pointer-events-none"></div>
        <div class="absolute top-1/4 left-0 w-48 h-48 bg-secondary-fixed-dim/20 rounded-full blur-3xl -translate-x-1/2 pointer-events-none"></div>
        <div class="absolute bottom-0 right-0 w-72 h-72 bg-primary-fixed/40 rounded-full blur-3xl translate-y-1/4 translate-x-1/4 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 w-full h-1/3 bg-gradient-to-t from-primary-fixed-dim/30 to-transparent pointer-events-none"></div>

        <!-- Main content -->
        <div class="flex-1 flex flex-col items-center justify-center w-full z-10">
            <!-- Logo -->
            <div class="relative w-48 h-48 mb-8 flex items-center justify-center">
                <div class="absolute inset-0 bg-white/30 rounded-full blur-xl"></div>
                <div class="w-36 h-36 rounded-full bg-white/40 backdrop-blur-sm border border-white/50 flex items-center justify-center relative z-10 shadow-[0_20px_40px_rgba(152,65,94,0.15)]">
                    <span class="material-symbols-outlined text-primary" style="font-variation-settings:'FILL' 1; font-size:64px;">cruelty_free</span>
                </div>
            </div>

            <!-- Typography -->
            <h1 class="text-display-lg font-bold text-on-secondary-fixed mb-3 text-center tracking-tight">CycleJels</h1>
            <p class="text-body-md text-on-surface-variant text-center max-w-[240px] leading-relaxed">
                Understand Your<br/>Body Better
            </p>
        </div>

        <!-- CTA Button -->
        <div class="w-full max-w-sm pb-8 z-10 relative">
            <a href="/cycle-j/register"
               class="w-full flex items-center justify-center py-4 px-6 rounded-full btn-gradient text-white font-semibold text-xl shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 active:translate-y-0">
                Mulai Sekarang
            </a>
            <a href="/cycle-j/login"
               class="w-full flex items-center justify-center mt-3 py-3 px-6 rounded-full text-on-surface-variant text-body-md hover:bg-white/30 transition-colors">
                Sudah punya akun? Masuk
            </a>
        </div>
    </div>

    <!-- ===== DESKTOP VIEW (≥768px) ===== -->
    <div class="hidden md:flex flex-col items-center justify-center min-h-screen bg-gradient-to-br from-surface-container-low via-surface-bright to-secondary-fixed/30 relative overflow-hidden">
        <!-- Floating blobs -->
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary-fixed-dim/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-secondary-fixed-dim/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70"></div>

        <div class="relative z-10 flex flex-col items-center text-center p-10 max-w-lg">
            <!-- Logo circle -->
            <div class="mb-8 relative flex justify-center items-center">
                <div class="absolute w-32 h-32 bg-primary/10 rounded-full blur-xl"></div>
                <div class="w-40 h-40 rounded-full bg-surface-container-lowest/60 backdrop-blur-md border border-white/40 shadow-[0_20px_40px_rgba(152,65,94,0.15)] flex items-center justify-center relative">
                    <span class="material-symbols-outlined text-primary" style="font-variation-settings:'FILL' 1; font-size:72px;">cruelty_free</span>
                </div>
            </div>

            <!-- Text -->
            <h1 class="text-display-lg font-bold text-primary mb-3 tracking-tight">CycleJels</h1>
            <p class="text-body-lg text-on-surface-variant mb-10 max-w-sm">
                Understand Your Body Better
            </p>

            <!-- Actions -->
            <div class="flex flex-col gap-3 w-full max-w-xs">
                <a href="/cycle-j/register"
                   class="w-full flex items-center justify-center gap-2 bg-gradient-to-r from-primary to-primary-container text-white font-semibold text-headline-sm py-4 px-8 rounded-full shadow-[0_10px_20px_rgba(152,65,94,0.2)] hover:shadow-[0_15px_30px_rgba(152,65,94,0.3)] transition-all duration-300 group">
                    Get Started
                    <span class="material-symbols-outlined text-[20px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
                </a>
                <a href="/cycle-j/login"
                   class="w-full flex items-center justify-center py-3 px-8 rounded-full text-on-surface-variant text-body-md hover:bg-surface-variant/50 transition-colors duration-200">
                    Log In
                </a>
            </div>
        </div>
    </div>
</div>
