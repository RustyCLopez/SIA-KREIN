<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SolarManage') | TechnoGrid Solar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/bootstrap.css', 'resources/css/app.css', 'resources/js/app.js'])
    <link href="{{ asset('css/solar.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-dark solar-nav">
    <div class="container-fluid px-3 px-xl-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
            <span class="brand-sun"><x-solar-icon name="sun" /></span><span>SolarManage</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#solarNavbar" aria-controls="solarNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span><span class="navbar-menu-label">Menu</span>
        </button>
        <div class="collapse navbar-collapse" id="solarNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0">
                @php
                    $navItems = [
                        ['dashboard', 'Dashboard'],
                        ['inquiries.index', 'Inquiries'],
                        ['customers.index', 'Customers'],
                        ['assessments.index', 'AI Assessment'],
                        ['quotations.index', 'Quotations'],
                        ['job-orders.index', 'Job Orders'],
                        ['inventory.index', 'Inventory'],
                        ['maintenance.index', 'Maintenance'],
                    ];
                @endphp
                @foreach($navItems as [$routeName, $label])
                    @php
                        $isActive = match ($routeName) {
                            'customers.index' => request()->routeIs('customers.*') && ! request()->routeIs('customers.assessment-*'),
                            'assessments.index' => request()->routeIs('assessments.*', 'customers.assessment-*'),
                            'inquiries.index' => request()->routeIs('inquiries.*'),
                            'quotations.index' => request()->routeIs('quotations.*'),
                            'job-orders.index' => request()->routeIs('job-orders.*'),
                            'inventory.index' => request()->routeIs('inventory.*'),
                            'maintenance.index' => request()->routeIs('maintenance.*'),
                            default => request()->routeIs($routeName),
                        };
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif href="{{ route($routeName) }}">{{ $label }}@if($routeName === 'inquiries.index' && $newInquiryCount > 0) <span class="badge rounded-pill text-bg-warning">{{ $newInquiryCount }}</span>@endif</a>
                    </li>
                @endforeach
            </ul>
            @auth
                <div class="d-flex align-items-center gap-3 py-2 py-xl-0">
                    <span class="navbar-text small">{{ auth()->user()->name }}</span>
                    <a class="nav-link small" href="{{ route('profile.edit') }}">Profile</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="btn btn-sm btn-outline-warning" type="submit">Log out</button>
                    </form>
                </div>
            @endauth
        </div>
    </div>
</nav>

<main class="container-fluid px-3 px-xl-4 py-4">
    @if(session('success')) <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div> @endif
    @if(session('error')) <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @isset($header)
        <header class="mb-3">{{ $header }}</header>
    @endisset
    @hasSection('content')
        @yield('content')
    @else
        {{ $slot ?? '' }}
    @endif
</main>
<footer class="solar-footer text-center py-4 small">SolarManage · TechnoGrid Solar · Solar Project and Customer Management</footer>
@stack('scripts')
</body>
</html>
