<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . " — CycleJels" : "CycleJels" ?></title>

    <meta name="theme-color" content="#98415e">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet"/>

    <!-- Material Symbols (Icons) -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    primary:                    '#98415e',
                    'primary-container':        '#ff94b4',
                    'on-primary':               '#ffffff',
                    'on-primary-container':     '#7a2846',
                    'primary-fixed':            '#ffd9e1',
                    secondary:                  '#6350a8',
                    'secondary-container':      '#b4a0fe',
                    'on-secondary':             '#ffffff',
                    'on-secondary-container':   '#463288',
                    'secondary-fixed':          '#e7deff',
                    tertiary:                   '#82533a',
                    'tertiary-container':       '#e2a788',
                    background:                 '#fff8f8',
                    surface:                    '#fff8f8',
                    'surface-bright':           '#fff8f8',
                    'surface-container-lowest': '#ffffff',
                    'surface-container-low':    '#fff0f2',
                    'surface-container':        '#fbeaec',
                    'surface-container-high':   '#f5e4e7',
                    'surface-container-highest':'#efdfe1',
                    'surface-variant':          '#efdfe1',
                    'on-surface':               '#22191b',
                    'on-surface-variant':       '#544246',
                    outline:                    '#867276',
                    'outline-variant':          '#d9c0c5',
                    error:                      '#ba1a1a',
                    'error-container':          '#ffdad6',
                    'on-error':                 '#ffffff',
                    'on-error-container':       '#93000a',
                },
                fontFamily: {
                    sans:    ['"Plus Jakarta Sans"', 'sans-serif'],
                    display: ['"Plus Jakarta Sans"', 'sans-serif'],
                },
                fontSize: {
                    'display-lg':  ['40px', { lineHeight: '1.2', fontWeight: '700' }],
                    'headline-lg': ['32px', { lineHeight: '1.2', fontWeight: '700' }],
                    'headline-md': ['24px', { lineHeight: '1.3', fontWeight: '600' }],
                    'headline-sm': ['20px', { lineHeight: '1.4', fontWeight: '600' }],
                    'body-lg':     ['18px', { lineHeight: '1.6' }],
                    'body-md':     ['16px', { lineHeight: '1.6' }],
                    'body-sm':     ['14px', { lineHeight: '1.5' }],
                    'label-sm':    ['12px', { lineHeight: '1.2', letterSpacing: '0.05em', fontWeight: '700' }],
                },
                borderRadius: {
                    DEFAULT: '0.25rem', sm: '0.375rem', md: '0.5rem',
                    lg: '0.75rem', xl: '1rem', '2xl': '1.25rem', '3xl': '1.5rem', full: '9999px',
                },
            }
        }
    }
    </script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">

    <!-- CSRF token for JS (used by getCSRF() in app.js) -->
    <?php
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
</head>
<body class="font-sans bg-background text-on-surface antialiased">

<!-- ===== TOP APP BAR (mobile) ===== -->
<header class="md:hidden fixed top-0 left-0 right-0 z-40 bg-surface-container-low/90 backdrop-blur-sm border-b border-outline-variant/30 px-4 py-3 flex items-center justify-between">
    <h1 class="text-headline-sm text-primary font-bold">CycleJels</h1>
    <?php $user = Auth::user(); ?>
    <a href="<?= APP_URL ?>/profile" class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container font-semibold text-sm">
        <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
    </a>
</header>

<!-- ===== DESKTOP SIDEBAR ===== -->
<aside class="hidden md:flex fixed top-0 left-0 bottom-0 w-64 bg-surface-container-low border-r border-outline-variant/30 flex-col z-40">
    <!-- Brand -->
    <div class="px-6 py-6 border-b border-outline-variant/20">
        <h1 class="text-headline-md text-primary font-bold">CycleJels</h1>
        <p class="text-body-sm text-on-surface-variant mt-0.5">Period Tracker</p>
    </div>

    <!-- Nav items -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        <?php
        $currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $navItems = [
            ['icon' => 'dashboard',  'label' => 'Dashboard',  'href' => APP_URL . '/dashboard'],
            ['icon' => 'calendar_month', 'label' => 'Kalender', 'href' => APP_URL . '/calendar'],
            ['icon' => 'mood',       'label' => 'Mood & Gejala', 'href' => APP_URL . '/mood'],
            ['icon' => 'bar_chart',  'label' => 'Statistik',  'href' => APP_URL . '/statistics'],
            ['icon' => 'download',   'label' => 'Export',     'href' => APP_URL . '/export'],
            ['icon' => 'person',     'label' => 'Profil',     'href' => APP_URL . '/profile'],
        ];
        foreach ($navItems as $item):
            $active = str_ends_with($currentPath, parse_url($item['href'], PHP_URL_PATH));
            $cls = $active
                ? 'bg-primary-container text-on-primary-container font-semibold'
                : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface';
        ?>
        <a href="<?= $item['href'] ?>"
           class="flex items-center gap-3 px-4 py-3 rounded-2xl transition-colors duration-150 <?= $cls ?>">
            <span class="material-symbols-outlined text-[22px]"><?= $item['icon'] ?></span>
            <span class="text-body-md"><?= $item['label'] ?></span>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- User & logout -->
    <?php $user = Auth::user(); ?>
    <div class="px-4 py-4 border-t border-outline-variant/20">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-9 h-9 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container font-bold text-sm flex-shrink-0">
                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="min-w-0">
                <p class="text-body-sm font-semibold text-on-surface truncate"><?= htmlspecialchars($user['name'] ?? '') ?></p>
                <p class="text-[12px] text-on-surface-variant truncate"><?= htmlspecialchars($user['email'] ?? '') ?></p>
            </div>
        </div>
        <a href="<?= APP_URL ?>/logout"
           class="flex items-center gap-2 px-3 py-2 rounded-xl text-on-surface-variant hover:bg-error-container hover:text-on-error-container transition-colors text-body-sm w-full">
            <span class="material-symbols-outlined text-[18px]">logout</span>
            Keluar
        </a>
    </div>
</aside>

<!-- ===== MAIN CONTENT ===== -->
<main class="pt-16 pb-24 md:pt-0 md:pb-0 md:ml-64 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 py-6 md:px-8 md:py-8">

        <?php
        // Flash message global
        if (isset($_SESSION['flash'])):
            $f = $_SESSION['flash'];
            unset($_SESSION['flash']);
            $fColor = match($f['type']) {
                'success' => 'bg-secondary-fixed/60 text-on-secondary-container',
                'error'   => 'bg-error-container text-on-error-container',
                'warning' => 'bg-tertiary-container/50 text-on-surface',
                default   => 'bg-surface-container text-on-surface',
            };
            $fIcon = match($f['type']) {
                'success' => 'check_circle',
                'error'   => 'error',
                'warning' => 'warning',
                default   => 'info',
            };
        ?>
        <div class="mb-4 px-4 py-3 rounded-xl flex items-center gap-2 text-body-md fade-in <?= $fColor ?>">
            <span class="material-symbols-outlined text-[20px]"><?= $fIcon ?></span>
            <?= htmlspecialchars($f['message']) ?>
        </div>
        <?php endif; ?>

        <?= $content ?>

    </div>
</main>

<!-- ===== BOTTOM NAV (mobile) ===== -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 glass-nav border-t border-outline-variant/20 flex items-center justify-around px-2 py-2 safe-bottom">
    <?php
    $bottomNav = [
        ['icon' => 'dashboard',      'label' => 'Home',     'href' => APP_URL . '/dashboard'],
        ['icon' => 'calendar_month', 'label' => 'Kalender', 'href' => APP_URL . '/calendar'],
        ['icon' => 'mood',           'label' => 'Mood',     'href' => APP_URL . '/mood'],
        ['icon' => 'bar_chart',      'label' => 'Statistik','href' => APP_URL . '/statistics'],
        ['icon' => 'person',         'label' => 'Profil',   'href' => APP_URL . '/profile'],
    ];
    foreach ($bottomNav as $n):
        $active = str_ends_with($currentPath, parse_url($n['href'], PHP_URL_PATH));
        $cls = $active
            ? 'text-primary'
            : 'text-on-surface-variant';
    ?>
    <a href="<?= $n['href'] ?>"
       class="flex flex-col items-center gap-0.5 px-3 py-1 rounded-xl transition-colors <?= $cls ?>">
        <span class="material-symbols-outlined text-[24px]"><?= $n['icon'] ?></span>
        <span class="text-[10px] font-medium"><?= $n['label'] ?></span>
    </a>
    <?php endforeach; ?>
</nav>

<!-- SweetAlert2 (konfirmasi hapus, notifikasi) -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<!-- Global JS -->
<script src="<?= APP_URL ?>/assets/js/app.js"></script>

</body>
</html>
