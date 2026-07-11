@extends('layouts.app')

@section('title', 'الرئيسية')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow">تم تسجيل الدخول</div>
            <h1>مرحبًا {{ $user->name }}.</h1>
            <p class="lead">هذه صفحتك الرئيسية لمتابعة طلب الاشتراك وبيانات السائق والمركبة عند توفرها.</p>
        </div>

        <div class="card">
            <h2>ملخص الحساب</h2>
            <div class="list">
                <div class="row">
                    <span>رقم الهاتف</span>
                    <strong>{{ $user->phone }}</strong>
                </div>

                @if ($student)
                    <div class="row">
                        <span>حالة الطلب</span>
                        <strong>{{ $student->application_status->value ?? $student->application_status }}</strong>
                    </div>
                    <div class="row">
                        <span>حالة الدفع</span>
                        <strong>{{ $student->payment_status->value ?? $student->payment_status }}</strong>
                    </div>

                    @if ($student->rejection_reason)
                        <div class="row">
                            <span>سبب الرفض</span>
                            <strong>{{ $student->rejection_reason }}</strong>
                        </div>
                    @endif

                    @if ($student->driver)
                        <div class="row">
                            <span>السائق</span>
                            <strong>{{ $student->driver->user?->name }}</strong>
                        </div>
                        <div class="row">
                            <span>هاتف السائق</span>
                            <strong>{{ $student->driver->user?->phone }}</strong>
                        </div>

                        @if ($student->driver->vehicle)
                            <div class="row">
                                <span>المركبة</span>
                                <strong>{{ $student->driver->vehicle->vehicle_type }}</strong>
                            </div>
                            <div class="row">
                                <span>رقم اللوحة</span>
                                <strong>{{ $student->driver->vehicle->plate_number }}</strong>
                            </div>
                        @endif
                    @endif
                @else
                    <div class="alert success">
                        الحساب اتفتح بنجاح. طلب الاشتراك لم يتم إنشاؤه بعد، وسيظهر هنا بعد إضافته من لوحة الإدارة أو شاشة الطلب القادمة.
                    </div>
                @endif
            </div>

            <form method="post" action="{{ route('student.logout') }}">
                @csrf
                <button class="button" type="submit">تسجيل خروج</button>
            </form>
        </div>
    </section>
@endsection
