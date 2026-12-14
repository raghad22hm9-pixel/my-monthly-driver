@extends('layouts.auth')
@section('title', 'تسجيل الدخول')
@section('auth-content')
<div class="auth-heading"><span class="auth-logo"><svg viewBox="0 0 24 24"><path d="M5 17h14l-1-7a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2l-1 7Z"></path><path d="M3 17h18M7 17v2M17 17v2M8 13h.01M16 13h.01"></path></svg></span><h1 data-ar="مرحبًا بعودتك" data-en="Welcome back">مرحبًا بعودتك</h1><p data-ar="سجّل الدخول إلى حساب سائقي الشهري" data-en="Sign in to your My Monthly Driver account">سجّل الدخول إلى حساب سائقي الشهري</p></div>
<div class="auth-card">
<form method="POST" action="{{ route('login.store') }}" class="form-stack">@csrf
    <div class="field"><label for="email" data-ar="البريد الإلكتروني" data-en="Email Address">البريد الإلكتروني</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@example.com">@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
    <div class="field"><div class="field-label-row"><label for="password" data-ar="كلمة المرور" data-en="Password">كلمة المرور</label></div><div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" required placeholder="••••••••"><button type="button" data-password-toggle aria-label="إظهار كلمة المرور"><svg class="eye-open" viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg><span class="sr-only" data-ar="إظهار" data-en="Show">إظهار</span></button></div>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
    <label class="checkbox"><input type="checkbox" name="remember" value="1"><span data-ar="تذكرني" data-en="Remember me">تذكرني</span></label>
    <button class="btn btn-primary btn-block auth-submit" type="submit" data-ar="تسجيل الدخول" data-en="Sign In">تسجيل الدخول</button>
</form>
<p class="auth-switch"><span data-ar="ليس لديك حساب؟" data-en="Don't have an account?">ليس لديك حساب؟</span> <a href="{{ route('register') }}" data-ar="إنشاء حساب" data-en="Create one">إنشاء حساب</a></p>
</div>
<a class="back-home" href="{{ route('home') }}"><span class="login-back-arrow" dir="ltr" aria-hidden="true" data-ar="&#8594;" data-en="&#8592;">&#8594;</span> <span data-ar="العودة إلى الرئيسية" data-en="Back to homepage">العودة إلى الرئيسية</span></a>
@endsection
