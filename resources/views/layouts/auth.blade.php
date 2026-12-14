@extends('layouts.app')
@section('hide-public-header', true)
@section('body-class', 'auth-page')
@section('content')
<section class="auth-shell">
    <div class="auth-main"><div class="auth-container">@yield('auth-content')</div></div>
</section>
@endsection
