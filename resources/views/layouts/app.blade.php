<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#16756A">
    <title>@yield('title', 'روافد السمُو للنقل')</title>
    <style>
        /* ==========================================================
           روافد السمُو — نظام تصميم واجهة الطالبة
           الألوان مسحوبة من شعار العلامة فقط:
           #16756A (الجناحان) · #A31F45 (السهم) · #FFFFFF (العمود)
           والمحايدات مائلة ناحية الأخضر لتنتمي لنفس العائلة.
           ========================================================== */
        :root {
            --teal-900: #0a3d37;
            --teal-800: #0e5c53;
            --teal-700: #16756a;
            --teal-200: #b9d6d1;
            --teal-100: #e3f0ed;
            --teal-50: #f1f7f6;

            --maroon-700: #a31f45;
            --maroon-100: #fbe8ee;

            --ink: #0f1f1d;
            --ink-2: #334743;
            --muted: #64807a;
            --line: #dbe7e4;
            --line-soft: #ecf3f1;
            --bg: #f4f8f7;
            --surface: #ffffff;

            --ok-700: #0d6b4f;
            --ok-100: #e4f3ec;
            --warn-700: #8a5a08;
            --warn-100: #fdf2e0;

            --r-sm: 10px;
            --r: 14px;
            --r-lg: 20px;
            --r-full: 999px;

            --sh: 0 2px 4px rgba(15, 31, 29, .04), 0 10px 20px -8px rgba(15, 31, 29, .10);

            --font: "Segoe UI", "Noto Sans Arabic", "Dubai", Tahoma, system-ui, -apple-system, sans-serif;
            --font-num: ui-monospace, "Cascadia Mono", Consolas, monospace;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html {
            min-width: 320px;
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            min-height: 100dvh;
            background: var(--bg);
            color: var(--ink);
            font-family: var(--font);
            font-size: 16px;
            line-height: 1.65;
            /* الخط العربي لا يتحمل التقارب السلبي — الحروف متصلة */
            letter-spacing: 0;
            -webkit-font-smoothing: antialiased;
        }

        a { color: var(--teal-800); }

        a, button, input, select, textarea {
            -webkit-tap-highlight-color: transparent;
            font-family: inherit;
        }

        :focus-visible {
            outline: 2px solid var(--teal-700);
            outline-offset: 2px;
        }

        h1, h2, h3 { margin: 0; line-height: 1.35; font-weight: 700; }

        /* ---------- الهيكل ---------- */
        .app {
            min-height: 100dvh;
            display: grid;
            grid-template-rows: auto 1fr auto;
        }

        .wrap {
            width: 100%;
            max-width: 1040px;
            margin-inline: auto;
            padding-inline: 20px;
        }

        .wrap--narrow { max-width: 470px; }

        /* ---------- الشريط العلوي ---------- */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            background: rgba(255, 255, 255, .9);
            backdrop-filter: saturate(140%) blur(10px);
            border-bottom: 1px solid var(--line);
        }

        .topbar__inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 62px;
            padding-block: 10px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
            text-decoration: none;
            color: inherit;
        }

        .mark {
            flex: 0 0 auto;
            width: var(--mark-size, 40px);
            height: var(--mark-size, 40px);
            display: grid;
            place-items: center;
            border-radius: calc(var(--mark-size, 40px) * .3);
            background: linear-gradient(150deg, var(--teal-700), var(--teal-900));
            box-shadow: 0 4px 12px rgba(10, 61, 55, .22);
        }

        .mark svg {
            display: block;
            width: 72%;
            height: 72%;
        }

        .brand__text { min-width: 0; }

        .brand__name {
            display: block;
            font-weight: 700;
            font-size: 15px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .brand__sub {
            display: block;
            font-size: 12.5px;
            color: var(--muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ---------- المحتوى ---------- */
        main { padding-block: 26px 40px; }

        .auth {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100dvh - 130px);
            padding-block: 20px;
        }

        .auth__inner { width: 100%; }

        /* ---------- البطاقات ---------- */
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--r-lg);
            box-shadow: var(--sh);
        }

        .card__body { padding: clamp(20px, 4vw, 30px); }

        .card__head {
            padding: clamp(18px, 3.5vw, 24px) clamp(20px, 4vw, 30px);
            border-bottom: 1px solid var(--line-soft);
        }

        .card__title { font-size: 20px; }

        .card__desc {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 14.5px;
            line-height: 1.7;
        }

        .page-head { margin-bottom: 18px; }

        .page-head h1 { font-size: clamp(21px, 4.4vw, 26px); }

        .page-head p {
            margin: 7px 0 0;
            color: var(--muted);
            font-size: 15px;
        }

        /* ---------- الحقول ---------- */
        .field { margin-bottom: 18px; }

        .label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            font-size: 14.5px;
            color: var(--ink-2);
        }

        .input, .select, .textarea, .file {
            display: block;
            width: 100%;
            min-height: 50px;
            padding: 12px 14px;
            color: var(--ink);
            font-size: 16px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--r);
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .select {
            padding-inline-end: 40px;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2364807a' stroke-width='2' stroke-linecap='round'%3E%3Cpath d='M5 8l5 5 5-5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 13px center;
            background-size: 18px;
        }

        .textarea {
            min-height: 104px;
            line-height: 1.7;
            resize: vertical;
        }

        .file { padding: 11px 13px; }

        .file::file-selector-button {
            margin-inline-end: 12px;
            padding: 9px 14px;
            color: var(--teal-800);
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            background: var(--teal-100);
            border: 0;
            border-radius: var(--r-sm);
            cursor: pointer;
        }

        .input:hover, .select:hover, .textarea:hover { border-color: var(--teal-200); }

        .input:focus, .select:focus, .textarea:focus, .file:focus {
            border-color: var(--teal-700);
            box-shadow: 0 0 0 3px rgba(22, 117, 106, .14);
        }

        .hint {
            margin-top: 7px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.65;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 18px;
        }

        .col-full { grid-column: 1 / -1; }

        /* ---------- الأزرار ---------- */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 50px;
            padding: 12px 20px;
            font-family: inherit;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            border-radius: var(--r);
            cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease, transform .08s ease;
        }

        .btn:active { transform: translateY(1px); }

        .btn--block { width: 100%; }

        .btn--primary {
            color: #fff;
            background: var(--teal-700);
            box-shadow: 0 6px 16px -6px rgba(14, 92, 83, .5);
        }

        .btn--primary:hover { background: var(--teal-800); }

        .btn--ghost {
            color: var(--teal-800);
            background: var(--surface);
            border-color: var(--line);
        }

        .btn--ghost:hover {
            background: var(--teal-50);
            border-color: var(--teal-200);
        }

        .btn--quiet {
            min-height: 42px;
            padding: 8px 14px;
            color: var(--ink-2);
            font-size: 14.5px;
            background: transparent;
            border-color: var(--line);
        }

        .btn--quiet:hover { background: var(--teal-50); }

        .btn[disabled] { opacity: .55; cursor: not-allowed; }

        .btn svg { width: 18px; height: 18px; flex: 0 0 auto; }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0;
            color: var(--muted);
            font-size: 13.5px;
        }

        .divider::before, .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        /* ---------- التنبيهات ---------- */
        .alert {
            display: flex;
            gap: 10px;
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid;
            border-radius: var(--r);
            font-size: 14.5px;
            line-height: 1.7;
        }

        .alert__icon { flex: 0 0 auto; margin-top: 3px; }
        .alert__icon svg { display: block; width: 17px; height: 17px; }
        .alert__body > div + div { margin-top: 3px; }

        .alert--error {
            color: #7d1633;
            background: var(--maroon-100);
            border-color: #f1ccd7;
        }

        .alert--success {
            color: var(--ok-700);
            background: var(--ok-100);
            border-color: #c6e5d6;
        }

        .alert--info {
            color: var(--teal-900);
            background: var(--teal-100);
            border-color: var(--teal-200);
        }

        .alert strong { font-weight: 700; }

        /* ---------- رمز التحقق ---------- */
        .otp-input {
            width: 100%;
            min-height: 68px;
            padding: 10px 14px;
            font-family: var(--font-num);
            font-size: 30px;
            font-weight: 600;
            letter-spacing: .42em;
            text-align: center;
            text-indent: .42em;
            direction: ltr;
            color: var(--ink);
            background: var(--teal-50);
            border: 1.5px solid var(--line);
            border-radius: var(--r);
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .otp-input:focus {
            background: var(--surface);
            border-color: var(--teal-700);
            box-shadow: 0 0 0 3px rgba(22, 117, 106, .14);
        }

        .debug-otp {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 15px;
            margin-bottom: 18px;
            color: var(--teal-900);
            background: var(--teal-50);
            border: 1px dashed var(--teal-200);
            border-radius: var(--r);
            font-size: 13.5px;
        }

        .debug-otp b {
            font-family: var(--font-num);
            font-size: 22px;
            letter-spacing: .2em;
            direction: ltr;
        }

        /* ---------- شريط حالة الطلب ---------- */
        .stepper {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            padding: 22px clamp(14px, 3vw, 26px) 18px;
            margin: 0;
            list-style: none;
        }

        .step {
            position: relative;
            padding-inline: 4px;
            text-align: center;
        }

        /* الخط الواصل — في RTL يمتد ناحية اليسار نحو الخطوة التالية */
        .step:not(:last-child)::after {
            content: "";
            position: absolute;
            top: 13px;
            inset-inline-start: 50%;
            width: 100%;
            height: 2px;
            background: var(--line);
        }

        .step__dot {
            position: relative;
            z-index: 1;
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            margin: 0 auto 9px;
            border-radius: var(--r-full);
            background: var(--surface);
            border: 2px solid var(--line);
            color: var(--muted);
            font-size: 12.5px;
            font-weight: 700;
        }

        .step__dot svg { display: block; width: 15px; height: 15px; }

        .step__label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
            line-height: 1.45;
        }

        .step--done .step__dot {
            background: var(--teal-700);
            border-color: var(--teal-700);
            color: #fff;
        }

        .step--done:not(:last-child)::after { background: var(--teal-700); }
        .step--done .step__label { color: var(--teal-800); }

        .step--current .step__dot {
            border-color: var(--teal-700);
            color: var(--teal-800);
            box-shadow: 0 0 0 4px rgba(22, 117, 106, .13);
        }

        .step--current .step__label { color: var(--ink); }

        .step--failed .step__dot {
            background: var(--maroon-700);
            border-color: var(--maroon-700);
            color: #fff;
        }

        .step--failed .step__label { color: var(--maroon-700); }

        /* ---------- بطاقات القيم ---------- */
        .tiles {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(148px, 1fr));
            gap: 12px;
            padding: 16px clamp(16px, 3vw, 26px);
            border-top: 1px solid var(--line-soft);
        }

        .tile {
            padding: 13px 15px;
            background: var(--teal-50);
            border: 1px solid var(--line-soft);
            border-radius: var(--r);
        }

        .tile__key {
            display: block;
            margin-bottom: 4px;
            color: var(--muted);
            font-size: 12.5px;
        }

        .tile__val {
            display: block;
            font-weight: 700;
            font-size: 15px;
        }

        .tile__val--ltr { direction: ltr; text-align: right; }

        /* ---------- الشارات ---------- */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border: 1px solid;
            border-radius: var(--r-full);
            font-size: 12.5px;
            font-weight: 700;
        }

        .badge--ok { color: var(--ok-700); background: var(--ok-100); border-color: #c6e5d6; }
        .badge--wait { color: var(--warn-700); background: var(--warn-100); border-color: #f2ddb6; }
        .badge--bad { color: var(--maroon-700); background: var(--maroon-100); border-color: #f1ccd7; }
        .badge--neutral { color: var(--ink-2); background: var(--teal-50); border-color: var(--line); }

        /* ---------- أقسام النموذج ---------- */
        .section + .section { border-top: 1px solid var(--line-soft); }

        .section__inner { padding: clamp(18px, 3.5vw, 26px) clamp(20px, 4vw, 30px); }

        .section__head {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            margin-bottom: 18px;
        }

        .section__num {
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            width: 27px;
            height: 27px;
            border-radius: var(--r-sm);
            background: var(--teal-100);
            color: var(--teal-800);
            font-size: 13.5px;
            font-weight: 700;
        }

        .section__title { font-size: 16.5px; }

        .section__note {
            margin: 2px 0 0;
            color: var(--muted);
            font-size: 13px;
        }

        /* ---------- قائمة التفاصيل ---------- */
        .dl {
            display: grid;
            gap: 1px;
            background: var(--line-soft);
            border: 1px solid var(--line-soft);
            border-radius: var(--r);
            overflow: hidden;
        }

        .dl__row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 6px 16px;
            padding: 13px 15px;
            background: var(--surface);
            font-size: 14.5px;
        }

        .dl__key { color: var(--muted); }
        .dl__val { font-weight: 600; overflow-wrap: anywhere; }
        .dl__val--ltr { direction: ltr; }

        /* ---------- بطاقة السائق ---------- */
        .driver {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px;
            margin-top: 16px;
            background: var(--teal-50);
            border: 1px solid var(--teal-200);
            border-radius: var(--r);
        }

        .driver__avatar {
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            border-radius: var(--r-full);
            background: var(--teal-700);
            color: #fff;
            font-weight: 700;
        }

        .driver__name { font-weight: 700; }

        .driver__meta {
            color: var(--muted);
            font-size: 13.5px;
            direction: ltr;
            text-align: right;
        }

        /* ---------- الخريطة ---------- */
        .map {
            height: 320px;
            background: #dfe9e6;
            border: 1px solid var(--line);
            border-radius: var(--r);
            overflow: hidden;
            touch-action: pan-x pan-y;
        }

        .map-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        /* ---------- شريط الإرسال ---------- */
        .submit-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px clamp(20px, 4vw, 30px);
            background: var(--surface);
            border-top: 1px solid var(--line-soft);
            border-radius: 0 0 var(--r-lg) var(--r-lg);
        }

        .submit-bar__note {
            max-width: 46ch;
            color: var(--muted);
            font-size: 13.5px;
        }

        /* ---------- التذييل ---------- */
        .foot {
            padding: 18px 0 26px;
            color: var(--muted);
            font-size: 13px;
            text-align: center;
        }

        .stack-16 > * + * { margin-top: 16px; }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0 0 0 0);
            white-space: nowrap;
            border: 0;
        }

        /* ---------- الموبايل ---------- */
        @media (max-width: 760px) {
            main { padding-block: 16px 26px; }

            .wrap { padding-inline: 14px; }

            .grid-2 { grid-template-columns: 1fr; }

            .card { border-radius: var(--r); }

            .brand__sub { display: none; }

            .stepper { padding: 18px 10px 14px; }

            .step__label { font-size: 11.5px; }

            .step__dot { width: 26px; height: 26px; }

            .step:not(:last-child)::after { top: 12px; }

            .map { height: 260px; }

            .submit-bar {
                position: sticky;
                bottom: 0;
                z-index: 30;
                flex-direction: column;
                align-items: stretch;
                padding: 14px;
                padding-bottom: max(14px, env(safe-area-inset-bottom));
                border-radius: 0;
                box-shadow: 0 -6px 20px -8px rgba(15, 31, 29, .18);
            }

            .submit-bar__note {
                order: 2;
                max-width: none;
                text-align: center;
            }

            .submit-bar .btn { width: 100%; }

            .otp-input { font-size: 25px; letter-spacing: .32em; text-indent: .32em; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation: none !important; }
        }
    </style>
    @stack('head')
</head>
<body>
    <div class="app">
        <header class="topbar">
            <div class="wrap topbar__inner">
                <span class="brand">
                    @include('partials.brand-mark', ['size' => 38])
                    <span class="brand__text">
                        <span class="brand__name">روافد السمُو للنقل</span>
                        <span class="brand__sub">@yield('topbar-sub', 'بوابة ترحيل الطالبات')</span>
                    </span>
                </span>

                @yield('topbar-actions')
            </div>
        </header>

        <main>
            @yield('content')
        </main>

        <footer class="foot">
            <div class="wrap">روافد السمُو للنقل &middot; خدمة الترحيل الجامعي للطالبات</div>
        </footer>
    </div>
    @stack('scripts')
</body>
</html>
