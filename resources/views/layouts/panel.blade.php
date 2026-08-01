<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a3d37">
    {{-- صفحة داخلية: لا تُفهرس ولا تُتبع --}}
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>@yield('title', 'لوحة التحكم')</title>
    <style>
        :root {
            --teal-900: #0a3d37;
            --teal-800: #0e5c53;
            --teal-700: #16756a;
            --teal-200: #b9d6d1;
            --teal-50: #f1f7f6;
            --maroon-100: #fbe8ee;
            --ink: #0f1f1d;
            --ink-2: #334743;
            --muted: #64807a;
            --line: #dbe7e4;
            --surface: #ffffff;
            --r: 14px;
            --font: "Segoe UI", "Noto Sans Arabic", "Dubai", Tahoma, system-ui, -apple-system, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px;
            color: var(--ink);
            font-family: var(--font);
            font-size: 16px;
            line-height: 1.65;
            background:
                radial-gradient(1100px 520px at 50% -8%, rgba(22, 117, 106, .16), transparent 70%),
                #eef4f3;
        }

        a, button, input { font-family: inherit; -webkit-tap-highlight-color: transparent; }

        :focus-visible { outline: 2px solid var(--teal-700); outline-offset: 2px; }

        .box {
            width: 100%;
            max-width: 400px;
        }

        .box__head {
            text-align: center;
            margin-bottom: 22px;
        }

        /* شعار العلامة — نفس الوسم المستخدم في واجهة الطالبة */
        .mark {
            display: grid;
            place-items: center;
            width: var(--mark-size, 40px);
            height: var(--mark-size, 40px);
            margin: 0 auto 14px;
            border-radius: calc(var(--mark-size, 40px) * .3);
            background: linear-gradient(150deg, var(--teal-700), var(--teal-900));
            box-shadow: 0 8px 22px -6px rgba(10, 61, 55, .45);
        }

        .mark svg {
            display: block;
            width: 72%;
            height: 72%;
        }

        .brand-name {
            margin: 0 0 4px;
            font-size: 13px;
            font-weight: 600;
            color: var(--teal-800);
        }

        h1 { margin: 0; font-size: 21px; font-weight: 700; line-height: 1.35; }

        .box__head p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        .card {
            padding: 26px 24px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 20px;
            box-shadow: 0 2px 4px rgba(15, 31, 29, .04), 0 18px 36px -14px rgba(15, 31, 29, .16);
        }

        .field { margin-bottom: 18px; }

        .label {
            display: block;
            margin-bottom: 7px;
            font-size: 14.5px;
            font-weight: 600;
            color: var(--ink-2);
        }

        .input {
            display: block;
            width: 100%;
            min-height: 50px;
            padding: 12px 14px;
            font-size: 16px;
            color: var(--ink);
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--r);
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .input:hover { border-color: var(--teal-200); }

        .input:focus {
            border-color: var(--teal-700);
            box-shadow: 0 0 0 3px rgba(22, 117, 106, .14);
        }

        .check {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 20px;
            font-size: 14.5px;
            color: var(--ink-2);
            cursor: pointer;
        }

        .check input {
            width: 18px;
            height: 18px;
            accent-color: var(--teal-700);
            cursor: pointer;
        }

        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 50px;
            padding: 12px 20px;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            background: var(--teal-700);
            border: 0;
            border-radius: var(--r);
            box-shadow: 0 6px 16px -6px rgba(14, 92, 83, .5);
            cursor: pointer;
            transition: background-color .15s ease, transform .08s ease;
        }

        .btn:hover { background: var(--teal-800); }
        .btn:active { transform: translateY(1px); }

        .alert {
            padding: 13px 15px;
            margin-bottom: 18px;
            color: #7d1633;
            font-size: 14.5px;
            line-height: 1.7;
            background: var(--maroon-100);
            border: 1px solid #f1ccd7;
            border-radius: var(--r);
        }

        .alert div + div { margin-top: 3px; }

        .foot {
            margin-top: 18px;
            color: var(--muted);
            font-size: 12.5px;
            text-align: center;
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>
