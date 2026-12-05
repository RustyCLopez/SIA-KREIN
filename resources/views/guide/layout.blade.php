<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | SolarManage</title>
    <link rel="stylesheet" href="{{ asset('css/guide.css') }}">
</head>
<body>
<header><nav><a class="brand" href="{{ route('guide') }}"><span class="brand-mark" aria-hidden="true">☀</span><span>SolarManage<small>TECHNOGRID SOLAR</small></span></a><a class="nav-login" href="{{ route('login') }}">Admin login <span aria-hidden="true">↗</span></a></nav></header>
<main>@yield('content')</main>
<footer><span>☀ &nbsp; SolarManage</span><span>Customer solar guide · Powered by TechnoGrid Solar</span></footer>
@stack('scripts')
</body>
</html>
