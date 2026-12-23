<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'TechAsset Manager') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="page-body">
        <a class="skip-link" href="#main-content">Skip to content</a>
        <header class="site-header">
            <div class="container header-inner">
                <a class="brand" href="{{ route('home') }}" aria-label="{{ config('app.name', 'TechAsset Manager') }} home">
                    <span class="brand-mark" aria-hidden="true">TA</span>
                    <span class="brand-name">{{ config('app.name', 'TechAsset Manager') }}</span>
                </a>

                <nav class="site-nav" aria-label="Primary">
                    <a class="nav-link" href="{{ route('home') }}">Home</a>
                    @auth
                        <a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a>
                        <form method="POST" action="{{ route('logout') }}" class="inline-form">
                            @csrf
                            <button type="submit" class="button button-secondary">Log out</button>
                        </form>
                    @else
                        @if (Route::has('login'))
                            <a class="button button-primary" href="{{ route('login') }}">Sign in</a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main id="main-content" class="site-main">
            {{ $slot }}
        </main>

        <footer class="site-footer">
            <div class="container footer-inner">
                <p>{{ config('app.name', 'TechAsset Manager') }} &middot; Asset lifecycle and custody management.</p>
                <p class="muted">Local-first application. No external runtime services required after installation.</p>
            </div>
        </footer>
    </body>
</html>
