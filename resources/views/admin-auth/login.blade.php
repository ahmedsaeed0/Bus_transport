@extends('layouts.panel')

@section('title', 'لوحة التحكم')

@section('content')
    <div class="box">
        <div class="box__head">
            @include('partials.brand-mark', ['size' => 56])
            <p class="brand-name">روافد السمُو للنقل</p>
            <h1>لوحة التحكم</h1>
            <p>الدخول متاح للموظفين المصرح لهم فقط.</p>
        </div>

        <div class="card">
            @if ($errors->any())
                <div class="alert" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.login.custom.submit') }}">
                @csrf

                <div class="field">
                    <label class="label" for="email">البريد الإلكتروني</label>
                    <input
                        class="input"
                        id="email"
                        name="email"
                        type="email"
                        dir="ltr"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username">
                </div>

                <div class="field">
                    <label class="label" for="password">كلمة المرور</label>
                    <input
                        class="input"
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password">
                </div>

                <label class="check" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1">
                    <span>تذكرني على هذا الجهاز</span>
                </label>

                <button class="btn" type="submit">دخول</button>
            </form>
        </div>

        <div class="foot">جميع محاولات الدخول مُسجَّلة.</div>
    </div>
@endsection
