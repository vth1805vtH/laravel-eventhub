<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Find your next favorite thing') · EventHub</title>
    @vite(['resources/css/app.css', 'resources/css/theme.css', 'resources/js/app.js'])
</head>
<body>
<header class="site-header"><div class="container nav-row">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">e</span> event<span>hub</span></a>
    <nav class="main-nav"><a href="{{ route('home') }}#explore">Explore</a><a href="{{ route('home') }}#categories">Categories</a>@auth @if(in_array(auth()->user()->role, ['organizer','admin']))<a href="{{ route('organizer.events') }}">Organize</a>@else<a href="{{ route('bookings.index') }}">My tickets</a>@endif @endauth</nav>
    <div class="nav-actions">@auth<a class="nav-name" href="{{ route('dashboard') }}">{{ auth()->user()->name }}</a><form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-light btn-sm">Sign out</button></form>@else<a class="nav-login" href="{{ route('login') }}">Log in</a><a class="btn btn-dark btn-sm" href="{{ route('register') }}">Get started <span>↗</span></a>@endauth</div>
</div></header>
@if(session('success'))<div class="container"><div class="flash success">{{ session('success') }}</div></div>@endif
@if($errors->any())<div class="container"><div class="flash error">{{ $errors->first() }}</div></div>@endif
<main>@yield('content')</main>
<footer class="site-footer"><div class="container footer-row"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">e</span> event<span>hub</span></a><span>Make room for a good time.</span><span>© {{ date('Y') }} EventHub</span></div></footer>
@stack('scripts')
</body></html>
