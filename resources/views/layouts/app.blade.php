<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'نظام ترحيل الطالبات')</title>
    <style>
        :root {
            --bg: #f4efe7;
            --ink: #17201d;
            --muted: #66736d;
            --card: #fffaf1;
            --line: #e6d8c5;
            --brand: #0f6b5f;
            --brand-dark: #0a4a43;
            --danger: #b42318;
            --success: #0f7b45;
            --shadow: 0 24px 70px rgba(23, 32, 29, .13);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--ink);
            font-family: "Aptos", "Segoe UI", Tahoma, sans-serif;
            background:
                radial-gradient(circle at 12% 14%, rgba(217, 144, 61, .22), transparent 34%),
                radial-gradient(circle at 82% 10%, rgba(15, 107, 95, .20), transparent 32%),
                linear-gradient(135deg, #fbf5ea 0%, var(--bg) 46%, #e7f1eb 100%);
        }

        .shell {
            width: min(1120px, calc(100% - 32px));
            min-height: 100vh;
            margin: 0 auto;
            display: grid;
            grid-template-rows: auto 1fr;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 24px 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 900;
            letter-spacing: -.03em;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 16px;
            color: #fff;
            background: linear-gradient(135deg, var(--brand), var(--brand-dark));
            box-shadow: 0 14px 32px rgba(15, 107, 95, .26);
        }

        .top-link {
            color: var(--brand-dark);
            text-decoration: none;
            font-weight: 800;
            border: 1px solid rgba(15, 107, 95, .22);
            border-radius: 999px;
            padding: 10px 16px;
            background: rgba(255, 250, 241, .58);
        }

        .hero {
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            align-items: center;
            gap: 42px;
            padding: 26px 0 70px;
        }

        .eyebrow {
            display: inline-flex;
            color: var(--brand-dark);
            font-weight: 900;
            background: rgba(15, 107, 95, .09);
            border: 1px solid rgba(15, 107, 95, .16);
            border-radius: 999px;
            padding: 8px 13px;
            margin-bottom: 18px;
        }

        h1 {
            margin: 0;
            font-size: clamp(36px, 6vw, 68px);
            line-height: 1.02;
            letter-spacing: -.06em;
        }

        .lead {
            max-width: 570px;
            color: var(--muted);
            font-size: 18px;
            line-height: 1.9;
            margin: 22px 0 0;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-top: 28px;
        }

        .stat {
            border: 1px solid rgba(230, 216, 197, .86);
            background: rgba(255, 250, 241, .56);
            border-radius: 20px;
            padding: 16px;
        }

        .stat strong {
            display: block;
            font-size: 22px;
            color: var(--brand-dark);
        }

        .stat span {
            color: var(--muted);
            font-size: 13px;
        }

        .card {
            background: rgba(255, 250, 241, .90);
            border: 1px solid rgba(230, 216, 197, .90);
            border-radius: 34px;
            box-shadow: var(--shadow);
            padding: clamp(24px, 4vw, 38px);
            backdrop-filter: blur(16px);
        }

        .card h2 {
            margin: 0 0 8px;
            font-size: 28px;
            letter-spacing: -.035em;
        }

        .card p {
            color: var(--muted);
            line-height: 1.8;
        }

        .field { margin-top: 18px; }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 900;
        }

        input {
            width: 100%;
            height: 54px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: #fffdf8;
            color: var(--ink);
            font-size: 17px;
            padding: 0 16px;
            outline: none;
            transition: border-color .18s, box-shadow .18s;
        }

        input:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 4px rgba(15, 107, 95, .12);
        }

        .button {
            width: 100%;
            border: 0;
            border-radius: 18px;
            padding: 16px 18px;
            margin-top: 22px;
            color: #fff;
            background: linear-gradient(135deg, var(--brand), var(--brand-dark));
            font-size: 17px;
            font-weight: 900;
            cursor: pointer;
            box-shadow: 0 18px 36px rgba(15, 107, 95, .22);
        }

        .button.secondary {
            width: auto;
            display: inline-flex;
            text-decoration: none;
            color: var(--brand-dark);
            background: transparent;
            border: 1px solid rgba(15, 107, 95, .22);
            box-shadow: none;
        }

        .alert {
            border-radius: 18px;
            padding: 14px 16px;
            margin: 18px 0;
            line-height: 1.7;
        }

        .alert.error {
            color: var(--danger);
            background: rgba(180, 35, 24, .08);
            border: 1px solid rgba(180, 35, 24, .18);
        }

        .alert.success {
            color: var(--success);
            background: rgba(15, 123, 69, .08);
            border: 1px solid rgba(15, 123, 69, .18);
        }

        .debug-code {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            color: var(--brand-dark);
            border: 1px dashed rgba(15, 107, 95, .38);
            background: rgba(15, 107, 95, .08);
        }

        .debug-code strong {
            font-size: 24px;
            letter-spacing: .12em;
            direction: ltr;
        }

        .list {
            display: grid;
            gap: 12px;
            margin-top: 22px;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 14px 16px;
            background: rgba(255, 255, 255, .48);
        }

        .row span { color: var(--muted); }
        .row strong { text-align: left; }
        .hint { margin-top: 16px; font-size: 14px; color: var(--muted); }

        @media (max-width: 850px) {
            .hero {
                grid-template-columns: 1fr;
                gap: 24px;
                padding-bottom: 36px;
            }

            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <main class="shell">
        <header class="topbar">
            <div class="brand">
                <div class="brand-mark">باص</div>
                <span>ترحيل الطالبات</span>
            </div>
            <a class="top-link" href="/admin">لوحة التحكم</a>
        </header>

        @yield('content')
    </main>
</body>
</html>
