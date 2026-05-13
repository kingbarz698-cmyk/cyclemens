<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . " — CycleJels" : "CycleJels - Period Tracker" ?></title>

    <!-- PWA -->
    <meta name="theme-color" content="#98415e">
    <meta name="description" content="Understand Your Body Better — CycleJels Period Tracker">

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
                    'primary-fixed-dim':        '#ffb1c6',
                    secondary:                  '#6350a8',
                    'secondary-container':      '#b4a0fe',
                    'on-secondary':             '#ffffff',
                    'on-secondary-container':   '#463288',
                    'secondary-fixed':          '#e7deff',
                    'secondary-fixed-dim':      '#ccbdff',
                    tertiary:                   '#82533a',
                    'tertiary-container':       '#e2a788',
                    'on-tertiary':              '#ffffff',
                    background:                 '#fff8f8',
                    surface:                    '#fff8f8',
                    'surface-dim':              '#e6d6d9',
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
                    'display-lg':         ['40px', { lineHeight: '1.2', fontWeight: '700', letterSpacing: '-0.02em' }],
                    'headline-lg':        ['32px', { lineHeight: '1.2', fontWeight: '700' }],
                    'headline-md':        ['24px', { lineHeight: '1.3', fontWeight: '600' }],
                    'headline-sm':        ['20px', { lineHeight: '1.4', fontWeight: '600' }],
                    'body-lg':            ['18px', { lineHeight: '1.6' }],
                    'body-md':            ['16px', { lineHeight: '1.6' }],
                    'body-sm':            ['14px', { lineHeight: '1.5' }],
                    'label-sm':           ['12px', { lineHeight: '1.2', letterSpacing: '0.05em', fontWeight: '700' }],
                },
                borderRadius: {
                    DEFAULT: '0.25rem',
                    sm:  '0.375rem',
                    md:  '0.5rem',
                    lg:  '0.75rem',
                    xl:  '1rem',
                    '2xl': '1.25rem',
                    '3xl': '1.5rem',
                    full: '9999px',
                },
            }
        }
    }
    </script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body class="font-sans bg-background text-on-surface antialiased">

<?= $content ?>

</body>
</html>
