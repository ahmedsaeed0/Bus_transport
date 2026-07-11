@extends('layouts.app')

@section('title', 'دخول الطالبات')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">دخول سريع برقم الهاتف</div>
            <h1>رحلتك للجامعة تبدأ من هنا.</h1>
            <p class="lead">
                سجلي دخولك أو أنشئي حساب جديد بنفس الخطوة. اكتبي رقم الهاتف، استلمي رمز التحقق، وبعدها يفتح لك البرنامج مباشرة.
            </p>
            <div class="stats">
                <div class="stat">
                    <strong>OTP</strong>
                    <span>تحقق آمن وسريع</span>
                </div>
                <div class="stat">
                    <strong>24/7</strong>
                    <span>متابعة الطلبات</span>
                </div>
                <div class="stat">
                    <strong>Admin</strong>
                    <span>إدارة من لوحة التحكم</span>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>تسجيل دخول أو حساب جديد</h2>
            <p>لو الرقم موجود بندخلك مباشرة، ولو جديد بننشئ الحساب تلقائيًا بعد التحقق.</p>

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

            <form method="post" action="{{ route('student.otp.request') }}">
                @csrf

                <div class="field">
                    <label for="name">الاسم</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="مثال: سارة أحمد">
                </div>

                <div class="field">
                    <label for="phone">رقم الهاتف</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="09xxxxxxxx" required autofocus>
                </div>

                <button class="button" type="submit">إرسال رمز التحقق</button>
            </form>

            <div class="hint">للدخول للوحة التحكم اضغط زر “لوحة التحكم” أعلى الصفحة.</div>
        </div>
    </section>
@endsection
