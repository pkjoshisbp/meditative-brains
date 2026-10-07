@extends('layouts.app-frontend')

@section('title', ($title ?? 'My Account') . ' — Mental Fitness Store')

@section('content')
<script src="{{ asset('js/account-equalizer.js') }}"></script>
<script>
(function () {
    const saved = localStorage.getItem('mentalfitness:appearance') || 'system';
    const dark = saved === 'dark' || (saved === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    document.documentElement.setAttribute('data-mf-theme', dark ? 'dark' : 'light');
})();
</script>
<style>
html[data-mf-theme="dark"] .card-header.bg-white,
html[data-mf-theme="dark"] .bg-white { background-color:#1f2937!important; }
html[data-mf-theme="dark"] .bg-light { background-color:#111827!important; }
html[data-mf-theme="dark"] .text-dark { color:#e5e7eb!important; }
html[data-mf-theme="dark"] .text-muted { color:#9ca3af!important; }
html[data-mf-theme="dark"] .border,
html[data-mf-theme="dark"] .border-bottom { border-color:#374151!important; }
</style>
<div class="container py-5" style="min-height:70vh;">
    <div class="row g-4">

        {{-- Sidebar --}}
        <div class="col-lg-3">
            <div class="card shadow-sm border-0 sticky-top" style="top:90px;">
                <div class="card-body p-0">
                    {{-- User info --}}
                    <div class="p-4 text-center border-bottom" style="background:linear-gradient(135deg,#0f172a,#1e3a5f);">
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
                            style="width:64px;height:64px;background:linear-gradient(135deg,#059669,#0891b2);font-size:1.6rem;color:#fff;font-weight:700;">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="fw-bold text-white">{{ Auth::user()->name }}</div>
                        <div class="small" style="color:#94a3b8;">{{ Auth::user()->email }}</div>
                    </div>
                    {{-- Nav links --}}
                    <nav class="nav flex-column p-2">
                        <a href="{{ route('account.dashboard') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.dashboard') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-home fa-fw"></i> Dashboard
                        </a>
                        <a href="{{ route('account.mental-fitness-audio') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.mental-fitness-audio') || request()->routeIs('account.mental-fitness-playlists.*') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-brain fa-fw"></i> Mental Fitness Audio
                        </a>
                        <a href="{{ route('account.daily-nudges') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.daily-nudges*') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-bell fa-fw"></i> Daily Nudges
                        </a>
                        <a href="{{ route('account.mental-fitness-music') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.mental-fitness-music') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-music fa-fw"></i> Mental Fitness Music
                        </a>
                        <a href="{{ route('account.attention-guide') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.attention-guide') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-bullseye fa-fw"></i> Attention Guide
                        </a>
                        <a href="{{ route('account.remote-player') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.remote-player*') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-play-circle fa-fw"></i> Remote Player
                        </a>
                        <a href="{{ route('account.devices') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.devices*') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-laptop fa-fw"></i> Devices
                        </a>
                        <a href="{{ route('account.library') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.library*') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-headphones fa-fw"></i> My Library
                        </a>
                        <a href="{{ route('account.orders') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.orders') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-receipt fa-fw"></i> My Orders
                        </a>
                        <a href="{{ route('account.profile') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.profile') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-user-edit fa-fw"></i> Profile & Password
                        </a>
                        <a href="{{ route('account.equalizer') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.equalizer') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-sliders-h fa-fw"></i> Equalizer
                        </a>
                        <a href="{{ route('account.settings') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.settings') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-cog fa-fw"></i> Settings
                        </a>
                        <a href="{{ route('account.help') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.help') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-question-circle fa-fw"></i> Help & FAQ
                        </a>
                        <a href="{{ route('account.affiliate') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded {{ request()->routeIs('account.affiliate') ? 'bg-primary text-white' : 'text-dark' }}">
                            <i class="fas fa-handshake fa-fw"></i> Affiliate
                        </a>
                        <hr class="my-2">
                        <a href="{{ route('home') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded text-dark">
                            <i class="fas fa-store fa-fw"></i> Browse Products
                        </a>
                        <a href="{{ route('logout') }}"
                            class="nav-link d-flex align-items-center gap-2 px-3 py-2 rounded text-danger"
                            onclick="event.preventDefault(); document.getElementById('account-logout-form').submit();">
                            <i class="fas fa-sign-out-alt fa-fw"></i> Logout
                        </a>
                        <form id="account-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                    </nav>
                </div>
            </div>
        </div>

        {{-- Main content --}}
        <div class="col-lg-9">
            @yield('account-content')
        </div>
    </div>
</div>
@endsection
