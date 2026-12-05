<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Account Access') | SolarManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="{{ asset('css/solar.css') }}" rel="stylesheet">
</head>
<body class="auth-page">
    <div class="auth-topbar">
        <a class="auth-brand" href="{{ route('login') }}"><span class="brand-sun">☀</span> SolarManage</a>
        <div class="d-flex gap-2">
            <a class="btn btn-sm {{ request()->routeIs('login') ? 'btn-warning' : 'btn-outline-light' }}" href="{{ route('login') }}">Log in</a>
            <a class="btn btn-sm {{ request()->routeIs('register') ? 'btn-warning' : 'btn-outline-light' }}" href="{{ route('register') }}">Register</a>
        </div>
    </div>
    <main class="auth-shell">
        <section class="auth-card">
            <div class="auth-visual">
                <div class="auth-visual-copy">
                    <span class="auth-eyebrow">TECHNOGRID SOLAR</span>
                    <h1>Powering a brighter future.</h1>
                    <p>Manage customers, solar assessments, quotations, installations, and maintenance in one place.</p>
                </div>
                <div class="solar-orbit orbit-one"></div><div class="solar-orbit orbit-two"></div>
            </div>
            <div class="auth-form-area">
                {{ $slot }}
            </div>
        </section>
        <p class="auth-caption">SolarManage · Solar Operations Management System</p>
    </main>
</body>
</html>
