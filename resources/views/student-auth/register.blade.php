@extends('layouts.app')

@section('title', 'إنشاء حساب')
@section('topbar-sub', 'حساب طالبة جديد')

@section('topbar-actions')
    <a class="btn btn--quiet" href="{{ route('student.login') }}">تسجيل الدخول</a>
@endsection

@section('content')
    <div class="wrap wrap--narrow auth">
        <div class="auth__inner">
            <div class="page-head">
                <h1>إنشاء حساب جديد</h1>
                <p>اكتبي اسمك ورقم جوالك، ونرسل رمز تحقق لتأكيد الرقم.</p>
            </div>

            <div class="card">
                <div class="card__body">
                    @include('partials.flash')

                    <form method="post" action="{{ route('student.register.otp.request') }}">
                        @csrf

                        <div class="field">
                            <label class="label" for="name">الاسم الكامل</label>
                            <input
                                class="input"
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                placeholder="مثال: سارة أحمد"
                                required
                                autofocus
                                autocomplete="name">
                        </div>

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
                                autocomplete="tel">
                            <div class="hint">هذه الصفحة للأرقام الجديدة فقط. لو الرقم مسجل من قبل، استخدمي تسجيل الدخول.</div>
                        </div>

                        <button class="btn btn--primary btn--block" type="submit">إرسال رمز التحقق</button>
                    </form>

                    <div class="divider">أو</div>

                    <a class="btn btn--ghost btn--block" href="{{ route('student.login') }}">
                        لديكِ حساب بالفعل؟ تسجيل الدخول
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
