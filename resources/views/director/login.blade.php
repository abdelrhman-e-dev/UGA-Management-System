@extends('director.layout')

@section('title', 'دخول بوابة المدير | UGA Management System')
@section('description', 'تسجيل الدخول إلى بوابة المدير لمتابعة التقارير المالية والإدارية لأكاديمية UGA.')

@section('body')
    <div class="login-page">
        <div class="login-theme">
            @include('director.partials.theme-switcher')
        </div>

        <div class="card login-card">
            <x-brand />
            <h1>بوابة المدير</h1>
            <p class="muted">أدخل كلمة مرور بوابة المدير للمتابعة.</p>

            @if ($errors->any())
                <div class="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('director.login.attempt') }}">
                @csrf
                <label for="password">كلمة المرور</label>
                <input id="password" name="password" type="password" required autofocus autocomplete="current-password">
                <button type="submit">دخول</button>
            </form>
        </div>
    </div>
@endsection
