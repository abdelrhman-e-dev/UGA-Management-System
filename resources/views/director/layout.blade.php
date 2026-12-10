<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'بوابة المدير')</title>
    <style>
        :root {
            --bg: #f8fafc;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --primary: #d97706;
            --primary-dark: #b45309;
            --danger: #dc2626;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }
        .page {
            width: min(960px, calc(100% - 32px));
            margin: 0 auto;
            padding: 32px 0 48px;
        }
        .login-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }
        .login-card {
            width: min(420px, 100%);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: var(--primary);
            color: #fff;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        h1 { margin: 16px 0 8px; font-size: 24px; }
        h2 { margin: 0 0 8px; font-size: 18px; }
        .muted { color: var(--muted); line-height: 1.7; }
        .alert {
            margin: 16px 0;
            padding: 12px 14px;
            border-radius: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--danger);
        }
        label { display: block; margin: 16px 0 8px; font-weight: 600; }
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 10px;
            font: inherit;
            background: #fff;
        }
        input[type="password"]:focus {
            outline: 2px solid rgba(217, 119, 6, 0.35);
            border-color: var(--primary);
        }
        button {
            border: 0;
            border-radius: 10px;
            padding: 12px 18px;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
            background: var(--primary);
            color: #fff;
        }
        button:hover { background: var(--primary-dark); }
        button.secondary {
            background: #fff;
            color: var(--text);
            border: 1px solid var(--line);
        }
        button.secondary:hover { background: #f8fafc; }
        .login-card button[type="submit"] { width: 100%; margin-top: 18px; }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }
        .topbar h1 { margin: 8px 0 0; }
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
            background: #fbfdff;
        }
        .stat-label { display: block; color: var(--muted); font-size: 13px; margin-bottom: 6px; }
        .stat-value { display: block; font-size: 20px; line-height: 1.4; }
        .stat-note { display: block; margin-top: 6px; color: var(--muted); font-size: 12px; line-height: 1.6; }
        .success { color: #15803d; }
        .danger { color: var(--danger); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--line);
            text-align: right;
            white-space: nowrap;
        }
        thead th { background: #f8fafc; color: var(--muted); font-size: 12px; font-weight: 700; }
        tfoot th { background: #f8fafc; font-weight: 700; }
        .progress {
            height: 8px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
            margin: 6px 0;
        }
        .progress.large { height: 14px; margin: 18px 0 10px; }
        .progress span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #d97706, #f59e0b);
        }
        .source-list { display: grid; gap: 14px; }
        .source-row { display: grid; gap: 4px; }
        .source-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .legend { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13px; margin: 8px 0 14px; }
        .dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .dot.income { background: #0f766e; }
        .dot.expense { background: var(--danger); }
        .chart-scroll { overflow-x: auto; padding-bottom: 4px; }
        .chart { display: flex; align-items: flex-end; gap: 6px; height: 240px; min-width: 720px; }
        .chart-month { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; }
        .bars { flex: 1; display: flex; align-items: flex-end; gap: 3px; width: 100%; }
        .bar { flex: 1; min-height: 0; border-radius: 4px 4px 0 0; }
        .bar.income { background: #0f766e; }
        .bar.expense { background: var(--danger); }
        .chart-label { font-size: 10px; color: var(--muted); white-space: nowrap; }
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
            border-radius: 10px;
            font: inherit;
            background: #fff;
        }
        .filters-action { display: flex; align-items: center; gap: 10px; }
        .filters-action button { white-space: nowrap; }
        .reset-link { color: var(--primary-dark); font-size: 13px; text-decoration: none; white-space: nowrap; }
        .reset-link:hover { text-decoration: underline; }
        .export-actions { display: flex; gap: 10px; margin: 0 0 16px; flex-wrap: wrap; }
        .export-link {
            display: inline-flex;
            align-items: center;
            padding: 10px 16px;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            text-decoration: none;
            font-weight: 700;
        }
        .export-link:hover { background: var(--primary-dark); }
        .export-link.secondary {
            background: #fff;
            color: var(--text);
            border: 1px solid var(--line);
        }
        .export-link.secondary:hover { background: #f8fafc; }
        @media (max-width: 760px) {
            .filters-grid { grid-template-columns: 1fr 1fr; }
            .filters-action { grid-column: 1 / -1; }
        }
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
