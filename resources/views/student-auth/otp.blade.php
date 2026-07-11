@extends('layouts.app')

@section('title', 'تأكيد الهاتف')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">خطوة التحقق</div>
            <h1>أدخلي الرمز ونفتح الحساب.</h1>
            <p class="lead">
                أرسلنا رمز تحقق للرقم {{ $phone }}. أثناء التطوير سيظهر الرمز هنا مباشرة حتى نقدر نجرب بدون SMS حقيقي.
            </p>
        </div>

        <div class="card">
            <h2>تأكيد رقم الهاتف</h2>
            <p>اكتبي رمز التحقق المكون من 6 أرقام.</p>

            @if (! empty($debugOtp))
                <div class="alert debug-code">
                    <span>رمز التجربة</span>
                    <strong>{{ $debugOtp }}</strong>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if (session('status'))
                <div class="alert success">{{ session('status') }}</div>
            @endif

            <form method="post" action="{{ route('student.otp.verify') }}">
                @csrf

                <div class="field">
                    <label for="otp">رمز التحقق</label>
                    <input id="otp" name="otp" type="text" inputmode="numeric" required autofocus maxlength="6" placeholder="000000">
                </div>

                <button class="button" type="submit">دخول البرنامج</button>
            </form>

            <a class="button secondary" href="{{ route('student.login') }}">رجوع وتغيير الرقم</a>
        </div>
    </section>
@endsection
