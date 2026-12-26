<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')

    <script>
        (() => {
            try {
                const stored = localStorage.getItem('theme') || 'system';
                const dark = stored === 'dark'
                    || (stored === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
            } catch (error) {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700" rel="stylesheet">
    @vite('resources/css/uga-tokens.css')
    @stack('styles')

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--uga-background);
            color: var(--uga-text);
            font-family: 'Cairo', 'Segoe UI', Tahoma, Arial, sans-serif;
            line-height: 1.7;
        }

        .page {
            width: min(960px, calc(100% - 32px));
            margin: 0 auto;
            padding: 32px 0 48px;
        }

        .login-page {
            position: relative;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 72px 24px 24px;
        }

        .login-theme {
            position: absolute;
            top: 24px;
            inset-inline-end: 24px;
        }

        .card {
            min-width: 0;
            background: var(--uga-surface);
            border: 1px solid var(--uga-border);
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--uga-shadow-raised);
        }

        .login-card {
            width: min(420px, 100%);
        }

        .uga-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .uga-brand-plate {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
        }

        .uga-brand-plate img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .uga-brand-name {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.04em;
            line-height: 1;
            color: var(--uga-text);
            white-space: nowrap;
        }

        html.dark .uga-brand-plate {
            background-color: var(--uga-logo-plate);
            padding: 4px;
        }

        h1 { margin: 16px 0 8px; font-size: 24px; }
        h2 { margin: 0 0 8px; font-size: 18px; }

        .muted {
            color: var(--uga-muted);
            line-height: 1.7;
        }

        .alert {
            margin: 16px 0;
            padding: 12px 14px;
            border-radius: 10px;
            background: var(--uga-danger-soft);
            border: 1px solid var(--uga-danger-border);
            color: var(--uga-danger);
        }

        label {
            display: block;
            margin: 16px 0 8px;
            color: var(--uga-text);
            font-weight: 600;
        }

        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--uga-border);
            border-radius: 8px;
            font: inherit;
            color: var(--uga-text);
            background: var(--uga-surface);
        }

        input[type="password"]:focus {
            outline: 2px solid var(--uga-focus);
            border-color: var(--uga-primary);
        }

        button {
            border: 0;
            border-radius: 8px;
            padding: 12px 18px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            background: var(--uga-primary);
            color: var(--uga-on-primary);
        }

        button:hover { background: var(--uga-primary-hover); }

        button.secondary {
            background: var(--uga-surface);
            color: var(--uga-text);
            border: 1px solid var(--uga-border);
        }

        button.secondary:hover { background: var(--uga-surface-muted); }

        button:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        button:focus-visible,
        input:focus-visible,
        select:focus-visible,
        a:focus-visible {
            outline: 2px solid var(--uga-focus);
            outline-offset: 2px;
        }

        .login-card button[type="submit"] {
            width: 100%;
            margin-top: 18px;
        }

        .theme-switcher {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px;
            border: 1px solid var(--uga-border);
            border-radius: 10px;
            background: var(--uga-surface);
        }

        .theme-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            padding: 0;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--uga-muted);
        }

        .theme-btn:hover {
            background: var(--uga-primary-soft);
            color: var(--uga-primary);
        }

        .theme-btn.is-active {
            background: var(--uga-primary-soft);
            color: var(--uga-primary);
        }

        .theme-btn svg {
            width: 19px;
            height: 19px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .topbar h1 { margin: 8px 0 0; }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .grid {
            display: grid;
            gap: 16px;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        }

        .widgets { display: grid; gap: 16px; min-width: 0; }
        .widgets > * { min-width: 0; }
        .section-head { margin-bottom: 16px; min-width: 0; }
        .section-head h2 { margin-bottom: 4px; }
        .section-head .muted { margin: 0; }

        .stats-grid {
            display: grid;
            gap: 12px;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .stat {
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--uga-border);
            border-radius: 12px;
            background: var(--uga-surface-muted);
        }

        .stat-label {
            display: block;
            color: var(--uga-muted);
            font-size: 13px;
            margin-bottom: 6px;
        }

        .stat-value {
            display: block;
            font-size: 20px;
            line-height: 1.4;
            font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }

        .stat-note {
            display: block;
            margin-top: 6px;
            color: var(--uga-muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .success { color: var(--uga-success); }
        .danger { color: var(--uga-danger); }

        .table-wrap {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            font-variant-numeric: tabular-nums;
        }

        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--uga-border);
            text-align: right;
            white-space: nowrap;
        }

        thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--uga-surface-muted);
            color: var(--uga-muted);
            font-size: 12px;
            font-weight: 700;
        }

        tfoot th {
            background: var(--uga-surface-muted);
            font-weight: 700;
        }

        .progress {
            height: 8px;
            border-radius: 999px;
            background: var(--uga-surface-muted);
            overflow: hidden;
            margin: 6px 0;
        }

        .progress.large { height: 14px; margin: 18px 0 10px; }

        .progress span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: var(--uga-primary);
        }

        .source-list { display: grid; gap: 14px; min-width: 0; }
        .source-row { display: grid; gap: 4px; min-width: 0; }

        .source-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-width: 0;
            flex-wrap: wrap;
        }

        .source-head > * { min-width: 0; }
        .source-head span { overflow-wrap: anywhere; }

        .source-head strong {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .legend {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--uga-muted);
            font-size: 13px;
            margin: 8px 0 14px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }

        .dot.income { background: var(--uga-income); }
        .dot.expense { background: var(--uga-expense); }

        .chart-scroll {
            max-width: 100%;
            overflow-x: auto;
            padding-bottom: 4px;
            -webkit-overflow-scrolling: touch;
        }

        .chart {
            display: flex;
            align-items: flex-end;
            gap: 6px;
            height: 240px;
            min-width: 720px;
        }

        .chart-month {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            height: 100%;
        }

        .bars {
            flex: 1;
            display: flex;
            align-items: flex-end;
            gap: 3px;
            width: 100%;
        }

        .bar {
            flex: 1;
            min-height: 0;
            border-radius: 4px 4px 0 0;
        }

        .bar.income { background: var(--uga-income); }
        .bar.expense { background: var(--uga-expense); }

        .chart-label {
            font-size: 10px;
            color: var(--uga-muted);
            white-space: nowrap;
        }

        .filters { margin-bottom: 16px; }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
            gap: 12px;
            align-items: end;
        }

        .filters label { margin: 0 0 6px; font-size: 13px; }

        .filters select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--uga-border);
            border-radius: 8px;
            font: inherit;
            color: var(--uga-text);
            background: var(--uga-surface);
        }

        .filters select:focus {
            outline: 2px solid var(--uga-focus);
            border-color: var(--uga-primary);
        }

        .filters-action { display: flex; align-items: center; gap: 10px; }
        .filters-action button { white-space: nowrap; }

        .reset-link {
            color: var(--uga-primary);
            font-size: 13px;
            text-decoration: none;
            white-space: nowrap;
        }

        .reset-link:hover { text-decoration: underline; }

        .export-actions {
            display: flex;
            gap: 10px;
            margin: 0 0 16px;
            flex-wrap: wrap;
        }

        .export-link {
            display: inline-flex;
            align-items: center;
            padding: 10px 16px;
            border-radius: 8px;
            background: var(--uga-primary);
            color: var(--uga-on-primary);
            text-decoration: none;
            font-weight: 700;
        }

        .export-link:hover { background: var(--uga-primary-hover); }

        .export-link.secondary {
            background: var(--uga-surface);
            color: var(--uga-text);
            border: 1px solid var(--uga-border);
        }

        .export-link.secondary:hover { background: var(--uga-surface-muted); }

        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        @media (max-width: 760px) {
            .page {
                width: calc(100% - 24px);
                padding: 20px 0 32px;
            }

            .card { padding: 18px; }
            h1 { font-size: 22px; }
            h2 { font-size: 17px; }

            .topbar { align-items: flex-start; flex-direction: column; }
            .topbar-actions { width: 100%; justify-content: space-between; }
            .filters-grid { grid-template-columns: 1fr 1fr; }
            .filters-action { grid-column: 1 / -1; }
            .stats-grid { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }

            .chart {
                min-width: 620px;
                height: 220px;
            }

            table { font-size: 13px; }
            th, td { padding: 8px 10px; }
        }

        @media (max-width: 520px) {
            .page {
                width: calc(100% - 16px);
                padding: 16px 0 28px;
            }

            .card { padding: 16px; }
            .filters-grid { grid-template-columns: 1fr; }
            .filters-action { flex-wrap: wrap; }
            .stats-grid { grid-template-columns: 1fr; }
            .export-actions { flex-direction: column; }
            .export-link { justify-content: center; }

            .source-head {
                align-items: flex-start;
                flex-direction: column;
                gap: 2px;
            }

            .chart {
                min-width: 560px;
                height: 200px;
            }

            .chart-label { font-size: 9px; }

            .table-wrap table {
                width: max-content;
                min-width: 100%;
            }
        }

        @media print {
            html,
            html.dark {
                color-scheme: light;
                --uga-background: #fdfcfe;
                --uga-surface: #fdfcfe;
                --uga-surface-muted: #f1f0f7;
                --uga-text: #17152a;
                --uga-muted: #5b5870;
                --uga-border: #e4e2ef;
                --uga-primary: #17152a;
                --uga-primary-hover: #17152a;
                --uga-primary-soft: #f1f0f7;
                --uga-on-primary: #fdfcfe;
                --uga-success: #15803d;
                --uga-danger: #b91c1c;
                --uga-focus: transparent;
                --uga-overlay: transparent;
                --uga-shadow: none;
                --uga-shadow-raised: none;
                --uga-income: #15803d;
                --uga-expense: #b91c1c;
            }

            body { background: var(--uga-background); }
            .card { box-shadow: none; }
            .theme-switcher,
            .filters,
            .export-actions,
            .topbar form { display: none; }
        }
    </style>
</head>
<body>
    @yield('body')

    <script>
        (() => {
            const root = document.documentElement;
            const storageKey = 'theme';
            const themeQuery = window.matchMedia('(prefers-color-scheme: dark)');
            const buttons = Array.from(document.querySelectorAll('[data-theme-option]'));
            const allowedThemes = ['light', 'dark', 'system'];

            const currentTheme = () => {
                try {
                    const stored = localStorage.getItem(storageKey);

                    return allowedThemes.includes(stored) ? stored : 'system';
                } catch (error) {
                    return 'system';
                }
            };

            const applyTheme = (theme) => {
                const isDark = theme === 'dark' || (theme === 'system' && themeQuery.matches);

                root.classList.toggle('dark', isDark);
                root.style.colorScheme = isDark ? 'dark' : 'light';

                buttons.forEach((button) => {
                    const isActive = button.dataset.themeOption === theme;

                    button.classList.toggle('is-active', isActive);
                    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
            };

            buttons.forEach((button) => {
                button.addEventListener('click', () => {
                    const theme = button.dataset.themeOption;

                    try {
                        localStorage.setItem(storageKey, theme);
                    } catch (error) {
                        // The theme still applies for the current page.
                    }

                    applyTheme(theme);
                });
            });

            themeQuery.addEventListener('change', () => {
                if (currentTheme() === 'system') {
                    applyTheme('system');
                }
            });

            window.addEventListener('storage', (event) => {
                if (event.key === storageKey) {
                    applyTheme(currentTheme());
                }
            });

            applyTheme(currentTheme());
        })();
    </script>
    @stack('scripts')
</body>
</html>
