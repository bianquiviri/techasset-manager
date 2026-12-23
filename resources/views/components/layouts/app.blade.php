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
    <body class="page-body app-body">
        <a class="skip-link" href="#main-content">Skip to content</a>
        <div class="app-shell">
            <aside class="app-sidebar">
                <a class="brand brand-sidebar" href="{{ route('dashboard') }}">
                    <span class="brand-mark" aria-hidden="true">TA</span>
                    <span class="brand-name">{{ config('app.name', 'TechAsset Manager') }}</span>
                </a>

                <p class="sidebar-label">Workspace</p>
                <nav class="sidebar-nav" aria-label="Application">
                    <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                    <span class="sidebar-link is-disabled" aria-disabled="true">Assets <span class="badge">Planned</span></span>
                    <span class="sidebar-link is-disabled" aria-disabled="true">Custody <span class="badge">Planned</span></span>
                    <span class="sidebar-link is-disabled" aria-disabled="true">Maintenance <span class="badge">Planned</span></span>
                </nav>

                <div class="sidebar-footer">
                    <p class="sidebar-user-label">Signed in as</p>
                    <p class="sidebar-user-name">{{ auth()->user()->name }}</p>
                    <p class="sidebar-user-email">{{ auth()->user()->email }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="button button-secondary button-block">Log out</button>
                    </form>
                </div>
            </aside>

            <div class="app-main-wrap">
                <header class="app-header">
                    <div>
                        <p class="eyebrow">Protected workspace</p>
                        <h1 class="page-title">{{ $heading ?? 'Dashboard' }}</h1>
                    </div>
                </header>

                <main id="main-content" class="app-main">
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
