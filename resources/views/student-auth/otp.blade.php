@extends('layouts.app')

@section('title', 'تأكيد الرمز')
@section('topbar-sub', $mode === 'login' ? 'رمز الدخول' : 'رمز إنشاء الحساب')

@section('topbar-actions')
    <a class="btn btn--quiet" href="{{ route('student.login') }}">تغيير الرقم</a>
@endsection

@section('content')
    <div class="wrap wrap--narrow auth">
        <div class="auth__inner">
            <div class="page-head">
                <h1>{{ $mode === 'login' ? 'أدخلي رمز الدخول' : 'أكملي إنشاء الحساب' }}</h1>
                <p>
                    أرسلنا رمزًا من 6 أرقام إلى
                    <strong dir="ltr" style="unicode-bidi: embed">{{ $phone }}</strong>
                </p>
            </div>

            <div class="card">
                <div class="card__body">
                    @if ($mode === 'login')
                        <div class="alert alert--info">
                            <span class="alert__icon" aria-hidden="true">
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="10" cy="7" r="3"/><path d="M4 17c0-3 2.7-4.5 6-4.5s6 1.5 6 4.5"/>
                                </svg>
                            </span>
                            <div class="alert__body">
                                @if ($existingName)
                                    <div>وجدنا حسابًا سابقًا باسم <strong>{{ $existingName }}</strong>.</div>
                                @else
                                    <div>يوجد حساب مسجل بهذا الرقم.</div>
                                @endif
                                <div>{{ $hasApplication ? 'لديكِ طلب محفوظ، وسيظهر لكِ بعد التحقق.' : 'لا يوجد طلب مكتمل بعد، ستكملين بياناتك بعد الدخول.' }}</div>
                            </div>
                        </div>
                    @else
                        <div class="alert alert--info">
                            <span class="alert__icon" aria-hidden="true">
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="10" cy="10" r="8"/><path d="M10 6.5v7M6.5 10h7"/>
                                </svg>
                            </span>
                            <div class="alert__body">هذا الرقم جديد، وسيتم إنشاء الحساب بعد إدخال الرمز الصحيح.</div>
                        </div>
                    @endif

                    @if (! empty($debugOtp))
                        <div class="debug-otp">
                            <span>رمز التجربة (بيئة التطوير)</span>
                            <b>{{ $debugOtp }}</b>
                        </div>
                    @endif

                    @include('partials.flash')

                    <form id="otp-form" method="post" action="{{ route('student.otp.verify') }}">
                        @csrf

                        <div class="field">
                            <label class="label" for="otp">رمز التحقق</label>
                            <input
                                class="otp-input"
                                id="otp"
                                name="otp"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="6"
                                placeholder="······"
                                required
                                autofocus
                                autocomplete="one-time-code">
                            <div class="hint">الرمز صالح لمدة 10 دقائق. بعد 5 محاولات خاطئة يلزم طلب رمز جديد.</div>
                        </div>

                        <button class="btn btn--primary btn--block" id="otp-submit" type="submit">
                            {{ $mode === 'login' ? 'تأكيد الدخول' : 'إكمال إنشاء الحساب' }}
                        </button>
                    </form>

                    <div class="divider">لم يصلكِ الرمز؟</div>

                    <a class="btn btn--ghost btn--block" href="{{ $mode === 'login' ? route('student.login') : route('student.register') }}">
                        رجوع وإعادة إرسال الرمز
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const otpField = document.getElementById('otp');
            const otpForm = document.getElementById('otp-form');
            const otpButton = document.getElementById('otp-submit');

            if (!otpField || !otpForm) {
                return;
            }

            // إرسال واحد فقط: الإرسال المزدوج كان يبطل الجلسة ويعيد الطالبة لصفحة الدخول
            let submitting = false;

            function lock() {
                if (submitting) {
                    return false;
                }

                submitting = true;

                if (otpButton) {
                    otpButton.disabled = true;
                    otpButton.textContent = 'جارٍ التحقق...';
                }

                return true;
            }

            // يمنع الضغط المتكرر على الزر وأي إرسال ثانٍ أثناء تحميل الصفحة
            otpForm.addEventListener('submit', (event) => {
                if (!lock()) {
                    event.preventDefault();
                }
            });

            otpField.addEventListener('input', () => {
                const digits = otpField.value.replace(/\D+/g, '').slice(0, 6);

                if (otpField.value !== digits) {
                    otpField.value = digits;
                }

                if (digits.length === 6 && !submitting) {
                    otpForm.requestSubmit();
                }
            });
        })();
    </script>
@endpush
