@extends('layouts.app')

@section('title', 'تسجيل الدخول')
@section('topbar-sub', 'تسجيل دخول الطالبات')

@section('topbar-actions')
    <a class="btn btn--quiet" href="{{ route('student.register') }}">إنشاء حساب</a>
@endsection

@section('content')
    <div class="wrap wrap--narrow auth">
        <div class="auth__inner">
            <div class="page-head">
                <h1>تسجيل الدخول</h1>
                <p>أدخلي رقم الجوال المسجل، ونرسل لكِ رمز تحقق لمرة واحدة.</p>
            </div>

            <div class="card">
                <div class="card__body">
                    @include('partials.flash')

                    <form method="post" action="{{ route('student.login.otp.request') }}">
                        @csrf

                        <div class="field">
                            <label class="label" for="phone">رقم الجوال</label>
                            <input
                                class="input"
                                id="phone"
                                name="phone"
                                type="tel"
                                inputmode="tel"
                                dir="ltr"
                                value="{{ old('phone') }}"
                                placeholder="05xxxxxxxx"
                                required
                                autofocus
                                autocomplete="tel">
                            <div class="hint">سيصلكِ الرمز على هذا الرقم، ولا تحتاجين كلمة مرور.</div>
                        </div>

                        <button class="btn btn--primary btn--block" type="submit">إرسال رمز الدخول</button>
                    </form>

                    <div class="divider">أو</div>

                    <a class="btn btn--ghost btn--block" href="{{ route('student.register') }}">
                        ليس لديكِ حساب؟ إنشاء حساب جديد
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
