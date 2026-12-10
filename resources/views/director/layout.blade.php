<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'بوابة المدير')</title>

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

    <style>
        :root {
            color-scheme: light;

            --bg: #f7f7fb;
            --card: #ffffff;
            --card-soft: #f1f0f7;
            --text: #17152a;
            --muted: #5b5870;
            --line: #e4e2ef;
            --primary: #6d28d9;
            --primary-dark: #5b21b6;
            --primary-soft: #f1ebff;
            --on-primary: #ffffff;
            --accent: #b45309;
            --success: #15803d;
            --danger: #b91c1c;
            --warning: #b45309;
            --danger-soft: #fef2f2;
            --danger-line: #fecaca;
            --focus: rgba(109, 40, 217, 0.32);
            --overlay: rgba(23, 21, 42, 0.48);
            --shadow: 0 10px 30px rgba(23, 21, 42, 0.06);
            --income: var(--success);
            --expense: var(--danger);
        }

        html.dark {
            color-scheme: dark;

            --bg: #0f0e17;
            --card: #191826;
            --card-soft: #201e32;
            --text: #f1f0f7;
            --muted: #a8a5bc;
            --line: #2e2c42;
            --primary: #a78bfa;
            --primary-dark: #c4b5fd;
            --primary-soft: rgba(167, 139, 250, 0.14);
            --on-primary: #17152a;
            --accent: #fbbf24;
            --success: #4ade80;
            --danger: #f87171;
            --warning: #fbbf24;
            --danger-soft: rgba(248, 113, 113, 0.12);
            --danger-line: rgba(248, 113, 113, 0.4);
            --focus: rgba(167, 139, 250, 0.38);
            --overlay: rgba(0, 0, 0, 0.62);
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            --income: var(--success);
            --expense: var(--danger);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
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
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 24px;
            box-shadow: var(--shadow);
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
            color: var(--text);
            white-space: nowrap;
        }

        html.dark .uga-brand-plate {
            background-color: #ffffff;
            padding: 4px;
        }

        h1 { margin: 16px 0 8px; font-size: 24px; }
        h2 { margin: 0 0 8px; font-size: 18px; }

        .muted {
            color: var(--muted);
            line-height: 1.7;
        }

        .alert {
            margin: 16px 0;
            padding: 12px 14px;
            border-radius: 10px;
            background: var(--danger-soft);
            border: 1px solid var(--danger-line);
            color: var(--danger);
        }

        label {
            display: block;
            margin: 16px 0 8px;
            color: var(--text);
            font-weight: 600;
        }

        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 8px;
            font: inherit;
            color: var(--text);
            background: var(--card);
        }

        input[type="password"]:focus {
            outline: 2px solid var(--focus);
            border-color: var(--primary);
        }

        button {
            border: 0;
            border-radius: 8px;
            padding: 12px 18px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            background: var(--primary);
            color: var(--on-primary);
        }

        button:hover { background: var(--primary-dark); }

        button.secondary {
            background: var(--card);
            color: var(--text);
            border: 1px solid var(--line);
        }

        button.secondary:hover { background: var(--card-soft); }

        .login-card button[type="submit"] {
            width: 100%;
            margin-top: 18px;
        }

        .theme-switcher {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--card);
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
            color: var(--muted);
        }

        .theme-btn:hover {
            background: var(--primary-soft);
            color: var(--primary);
        }

        .theme-btn.is-active {
            background: var(--primary-soft);
            color: var(--primary);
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

        .widgets { display: grid; gap: 16px; }
        .section-head { margin-bottom: 16px; }
        .section-head h2 { margin-bottom: 4px; }
        .section-head .muted { margin: 0; }

        .stats-grid {
            display: grid;
            gap: 12px;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .stat {
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--card-soft);
        }

        .stat-label {
            display: block;
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 6px;
        }

        .stat-value {
            display: block;
            font-size: 20px;
            line-height: 1.4;
            font-variant-numeric: tabular-nums;
        }

        .stat-note {
            display: block;
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .success { color: var(--success); }
        .danger { color: var(--danger); }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            font-variant-numeric: tabular-nums;
        }

        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            text-align: right;
            white-space: nowrap;
        }

        thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--card-soft);
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        tfoot th {
            background: var(--card-soft);
            font-weight: 700;
        }

        .progress {
            height: 8px;
            border-radius: 999px;
            background: var(--card-soft);
            overflow: hidden;
            margin: 6px 0;
        }

        .progress.large { height: 14px; margin: 18px 0 10px; }

        .progress span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: var(--primary);
        }

        .source-list { display: grid; gap: 14px; }
        .source-row { display: grid; gap: 4px; }

        .source-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .source-head strong { font-variant-numeric: tabular-nums; }

        .legend {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 13px;
            margin: 8px 0 14px;
        }

        .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }

        .dot.income { background: var(--income); }
        .dot.expense { background: var(--expense); }

        .chart-scroll { overflow-x: auto; padding-bottom: 4px; }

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

        .bar.income { background: var(--income); }
        .bar.expense { background: var(--expense); }

        .chart-label {
            font-size: 10px;
            color: var(--muted);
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
            border: 1px solid var(--line);
            border-radius: 8px;
            font: inherit;
            color: var(--text);
            background: var(--card);
        }

        .filters select:focus {
            outline: 2px solid var(--focus);
            border-color: var(--primary);
        }

        .filters-action { display: flex; align-items: center; gap: 10px; }
        .filters-action button { white-space: nowrap; }

        .reset-link {
            color: var(--primary);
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
            background: var(--primary);
            color: var(--on-primary);
            text-decoration: none;
            font-weight: 700;
        }

        .export-link:hover { background: var(--primary-dark); }

        .export-link.secondary {
            background: var(--card);
            color: var(--text);
            border: 1px solid var(--line);
        }

        .export-link.secondary:hover { background: var(--card-soft); }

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
            .topbar { align-items: flex-start; flex-direction: column; }
            .topbar-actions { width: 100%; justify-content: space-between; }
            .filters-grid { grid-template-columns: 1fr 1fr; }
            .filters-action { grid-column: 1 / -1; }
        }

        @media (max-width: 520px) {
            .filters-grid { grid-template-columns: 1fr; }
        }

        @media print {
            html,
            html.dark {
                color-scheme: light;
                --bg: #ffffff;
                --card: #ffffff;
                --card-soft: #f3f4f6;
                --text: #111827;
                --muted: #4b5563;
                --line: #d1d5db;
                --primary: #111827;
                --primary-dark: #111827;
                --primary-soft: #ffffff;
                --on-primary: #ffffff;
                --success: #047857;
                --danger: #b91c1c;
                --focus: transparent;
                --overlay: transparent;
                --shadow: none;
                --income: #047857;
                --expense: #b91c1c;
            }

            body { background: #ffffff; }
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
</body>
</html>
