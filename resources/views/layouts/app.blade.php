<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    @include('partials.language-bootstrap')@include('partials.session-guard')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="نقل شهري موثوق لطلاب جامعة نجران">
    <title>@yield('title', 'سائقي الشهري')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/lucide.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
<script src="{{ asset('js/subscription-pricing.js') }}?v={{ filemtime(public_path('js/subscription-pricing.js')) }}" defer></script></head>
<body class="@yield('body-class')">
    <a class="skip-link" href="#main-content" data-ar="انتقل إلى المحتوى" data-en="Skip to content">انتقل إلى المحتوى</a>
    @unless(View::hasSection('hide-public-header'))
    <header class="site-header">
        <div class="container nav-wrap">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 17h14l-1-7a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2l-1 7Z"></path><path d="M3 17h18M7 17v2M17 17v2M8 13h.01M16 13h.01"></path></svg></span>
                <span class="brand-copy"><strong>My Monthly Driver</strong><small>سائقي الشهري</small></span>
            </a>
            <nav class="site-nav" id="site-menu" data-menu>
                <a href="{{ route('home') }}" data-ar="الرئيسية" data-en="Home">الرئيسية</a>
                <a href="{{ route('home') }}#how" data-ar="كيف تعمل" data-en="How It Works">كيف تعمل</a>
                <a href="{{ route('drivers.index') }}" data-ar="ابحث عن سائق" data-en="Find Drivers">ابحث عن سائق</a>
                <a href="{{ route('home') }}#about" data-ar="عن المنصة" data-en="About">عن المنصة</a>
                <div class="mobile-menu-account">
                    @guest<a href="{{ route('login') }}" data-ar="تسجيل الدخول" data-en="Login">تسجيل الدخول</a><a class="mobile-register" href="{{ route('register') }}" data-ar="إنشاء حساب" data-en="Create Account">إنشاء حساب</a>@else<a class="mobile-register" href="{{ route(auth()->user()->dashboardRoute()) }}" data-ar="لوحة التحكم" data-en="Dashboard">لوحة التحكم</a>@endguest
                </div>
            </nav>
            <div class="nav-actions">
                <button class="language-toggle" type="button" data-language-toggle><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"></path></svg><span data-language-label>English</span></button>
                @guest
                    <a class="nav-login" href="{{ route('login') }}" data-ar="تسجيل الدخول" data-en="Login">تسجيل الدخول</a>
                    <a class="btn btn-primary btn-sm" href="{{ route('register') }}" data-ar="إنشاء حساب" data-en="Create Account">إنشاء حساب</a>
                @else
                    <a class="btn btn-primary btn-sm" href="{{ route(auth()->user()->dashboardRoute()) }}" data-ar="لوحة التحكم" data-en="Dashboard">لوحة التحكم</a>
                @endguest
            </div>
            <div class="mobile-actions">
                <button class="mobile-language" type="button" data-language-toggle aria-label="تغيير اللغة"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"></path></svg><span data-language-label>EN</span></button>
                <button class="menu-toggle" type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false"><span></span><span></span><span></span><span class="sr-only">القائمة</span></button>
            </div>
        </div>
    </header>
    @endunless
    @if(session('logout_notice') && session('success'))<div class="alert alert-success floating-alert logout-alert" data-alert data-legacy-logout>{{ session('success') }}<button type="button" data-dismiss aria-label="Close">×</button></div>@endif
    <main id="main-content">@include('partials.flash-messages')@yield('content')</main>
    @yield('footer')
</body>
</html>
