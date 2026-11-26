<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- First-party browser confirmation runs before styles, Livewire and widgets. --}}
    <script>
    (function () {
        if (location.pathname.startsWith('/admin') || location.pathname.startsWith('/marketing')) return;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const id = window.crypto?.randomUUID?.() || 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
                const r = Math.random()*16|0; return (c === 'x' ? r : (r & 3 | 8)).toString(16);
            });
            fetch(@json(route('marketing.event')), {
                method:'POST', credentials:'same-origin', keepalive:true,
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify({event_name:'BrowserReady',event_id:id,properties:{content_name:location.pathname.slice(0,190)}})
            }).catch(() => {});
        } catch (e) {}
    })();
    </script>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=20261018">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=20261018">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=20261018">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=20261018">

    <title>@yield('title', $title ?? 'Mental Fitness Lab - Premium Mental Wellness Audio')</title>
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="@yield('description', $description ?? 'Discover premium mental wellness audio, guided affirmations, meditation tracks, sleep audio, monaural beats, ebooks, and audiobooks designed to train your mind.')">
    <meta name="keywords" content="@yield('keywords', $keywords ?? 'mental fitness, mental wellness audio, TTS affirmations, sleep music, meditation, monaural beats, isochronic tones, solfeggio frequencies, nature sounds, happiness ebook, audiobook')">
    
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', $title ?? 'Mental Fitness Lab')">
    <meta property="og:description" content="@yield('description', $description ?? 'Premium mental wellness audio, ebooks, and audiobooks to train your mind.')">
    <meta property="og:image" content="{{ asset('images/og-image.jpg') }}">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ url()->current() }}">
    <meta property="twitter:title" content="@yield('title', $title ?? 'Mental Fitness Lab')">
    <meta property="twitter:description" content="@yield('description', $description ?? 'Premium mental wellness audio, ebooks, and audiobooks to train your mind.')">
    <meta property="twitter:image" content="{{ asset('images/og-image.jpg') }}">

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,600" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @livewireStyles
    <style>
        .storefront-navbar {
            background: #111827;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .storefront-navbar .nav-link {
            color: rgba(255,255,255,0.76);
            font-weight: 600;
            padding: 0.7rem 0.85rem;
        }
        .storefront-navbar .nav-link:hover,
        .storefront-navbar .nav-link.active {
            color: #fff;
        }
        .storefront-navbar .dropdown-menu {
            border: 0;
            border-radius: 8px;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.18);
        }
        .footer-link {
            color: rgba(255,255,255,0.78);
            text-decoration: none;
        }
        .footer-link:hover {
            color: #fff;
        }
        /* Mobile's four primary destinations are always one tap away. */
        .mf-mobile-shortcuts { display: none; }
        @media (max-width: 991.98px) {
            .mf-mobile-shortcuts {
                display: block;
                background: #fff;
                border-bottom: 1px solid #dce7dd;
                padding: 9px 12px 11px;
            }
            .mf-mobile-shortcuts-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                max-width: 640px;
                margin: 0 auto;
            }
            body.mf-storefront .mf-mobile-shortcut {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                min-width: 0;
                min-height: 43px;
                padding: 8px 5px;
                border: 1px solid #cfdfd2;
                border-radius: 9px;
                background: #f5f9f5;
                color: #164631;
                text-decoration: none;
                font-size: .85rem;
                font-weight: 750;
                line-height: 1.15;
                text-align: center;
            }
            body.mf-storefront .mf-mobile-shortcut i { font-size: .9rem; flex-shrink: 0; }
            body.mf-storefront .mf-mobile-shortcut-buy {
                border-color: #e98611;
                background: #e98611;
                color: #fff;
            }
            body.mf-storefront .mf-mobile-shortcut.is-active:not(.mf-mobile-shortcut-buy) {
                border-color: #145439;
                background: #e5f1e8;
            }
            body.mf-storefront .mf-mobile-shortcut:focus-visible { outline: 3px solid #145439; outline-offset: 2px; }
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/flat-no-shadows.css') }}?v=20261020b">
    <link rel="stylesheet" href="{{ asset('css/typography-20261021.css') }}?v=20261021b">
    <link rel="stylesheet" href="{{ asset('css/square-corners-20261026.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/mental-fitness-palette-20261114.css') }}?v=1">
    @yield('structured_data')
</head>
<body class="mf-storefront">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top storefront-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
                <div class="logo-container me-3">
                    <div style="width:44px;height:44px;background:linear-gradient(135deg,#059669,#0891b2);border-radius:12px;display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-brain fa-lg text-white"></i>
                    </div>
                </div>
                <div class="d-flex flex-column justify-content-center">
                    <span class="fw-bold fs-4 lh-1">Mental<span style="color:#34d399">Fitness</span> Lab</span>
                    <small class="lh-1" style="color:#94a3b8;font-size:0.6rem;letter-spacing:0.12em;text-transform:uppercase;">Train Your Mind</small>
                </div>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                            Home
                        </a>
                    </li>
                    <li class="nav-item d-none d-lg-block"><a class="nav-link {{ request()->routeIs('audiobooks.*') ? 'active' : '' }}" href="{{ route('audiobooks.index') }}">Audiobooks</a></li>
                    <li class="nav-item d-none d-lg-block"><a class="nav-link {{ request()->routeIs('quick-buy') ? 'active' : '' }}" href="{{ route('quick-buy') }}">Quick Buy</a></li>
                    <li class="nav-item d-none d-lg-block">
                        <a class="nav-link {{ request()->routeIs('products') ? 'active' : '' }}" href="{{ route('products') }}">
                            Store
                        </a>
                    </li>
                    <li class="nav-item d-none d-lg-block">
                        <a class="nav-link {{ request()->is('mind-audio') ? 'active' : '' }}" href="{{ route('audio.catalog') }}">
                            Audio Library
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('blog*') ? 'active' : '' }}" href="{{ route('blog') }}">
                            Blog
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-mf-dropdown-toggle aria-expanded="false">
                            More
                        </a>
                        <ul class="dropdown-menu p-2">
                            <li><a class="dropdown-item rounded" href="{{ route('subscription') }}">
                                <i class="fas fa-star me-2 text-warning"></i>Subscription Plans
                            </a></li>
                            <li><a class="dropdown-item rounded" href="{{ route('about') }}">
                                <i class="fas fa-circle-info me-2 text-success"></i>About Mental Fitness Lab
                            </a></li>
                            <li><a class="dropdown-item rounded" href="{{ route('contact') }}">
                                <i class="fas fa-envelope me-2 text-primary"></i>Contact
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('audio.catalog') }}">
                                <i class="fas fa-microphone-alt me-2 text-primary"></i>Mental Wellness Audio
                            </a></li>
                            <li><a class="dropdown-item" href="{{ route('products', ['categoryId' => 2]) }}">
                                <i class="fas fa-moon me-2 text-info"></i>Sleep Aid Music
                            </a></li>
                            <li><a class="dropdown-item" href="{{ route('products', ['categoryId' => 3]) }}">
                                <i class="fas fa-leaf me-2 text-success"></i>Meditation Music
                            </a></li>
                            <li><a class="dropdown-item" href="{{ route('products', ['categoryId' => 4]) }}">
                                <i class="fas fa-wave-square me-2 text-warning"></i>Binaural Beats
                            </a></li>
                            <li><a class="dropdown-item" href="{{ route('products', ['categoryId' => 5]) }}">
                                <i class="fas fa-tree me-2 text-success"></i>Nature Sounds
                            </a></li>
                            <li><a class="dropdown-item" href="{{ route('products', ['categoryId' => 6]) }}">
                                <i class="fas fa-yin-yang me-2 text-purple"></i>Solfeggio Frequencies
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('products') }}">
                                <i class="fas fa-th-large me-2"></i>View All Categories
                            </a></li>
                        </ul>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link position-relative" href="{{ route('cart') }}">
                                <i class="fas fa-shopping-cart me-1"></i>Cart
                                @php
                                    $cartCount = auth()->user()->cartItems()->count();
                                @endphp
                                @if($cartCount > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                        {{ $cartCount }}
                                    </span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-mf-dropdown-toggle aria-expanded="false">
                                <i class="fas fa-user-circle me-2"></i>{{ Auth::user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('account.dashboard') }}">
                                    <i class="fas fa-tachometer-alt me-2"></i>My Account
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('account.library') }}">
                                    <i class="fas fa-headphones me-2"></i>My Library
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('account.orders') }}">
                                    <i class="fas fa-receipt me-2"></i>My Orders
                                </a></li>
                                <li><a class="dropdown-item" href="{{ route('account.profile') }}">
                                    <i class="fas fa-user-edit me-2"></i>Profile
                                </a></li>
                                @if(Auth::user()->isAdmin())
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                        <i class="fas fa-cog me-2"></i>Admin Panel
                                    </a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    {{-- Prominent destinations stay visible on small screens without opening the menu. --}}
    <nav class="mf-mobile-shortcuts d-lg-none" aria-label="Explore Mental Fitness Lab">
        <div class="mf-mobile-shortcuts-grid">
            <a class="mf-mobile-shortcut {{ request()->routeIs('audiobooks.*') ? 'is-active' : '' }}" href="{{ route('audiobooks.index') }}" @if(request()->routeIs('audiobooks.*')) aria-current="page" @endif>
                <i class="fas fa-headphones" aria-hidden="true"></i><span>Audiobooks</span>
            </a>
            <a class="mf-mobile-shortcut mf-mobile-shortcut-buy {{ request()->routeIs('quick-buy') ? 'is-active' : '' }}" href="{{ route('quick-buy') }}" @if(request()->routeIs('quick-buy')) aria-current="page" @endif>
                <i class="fas fa-bag-shopping" aria-hidden="true"></i><span>Quick Buy</span>
            </a>
            <a class="mf-mobile-shortcut {{ request()->routeIs('products') ? 'is-active' : '' }}" href="{{ route('products') }}" @if(request()->routeIs('products')) aria-current="page" @endif>
                <i class="fas fa-store" aria-hidden="true"></i><span>Store</span>
            </a>
            <a class="mf-mobile-shortcut {{ request()->is('mind-audio') ? 'is-active' : '' }}" href="{{ route('audio.catalog') }}" @if(request()->is('mind-audio')) aria-current="page" @endif>
                <i class="fas fa-music" aria-hidden="true"></i><span>Audio Library</span>
            </a>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        {{ $slot ?? '' }}
        @hasSection('content')
            @yield('content')
        @endif
    </main>

    <style>
        .mf-footer-contact li > i { flex: 0 0 18px; text-align:center; margin-top: .25em; color:#f0f2f4; }
        .mf-footer-contact li > a, .mf-footer-contact li > span { min-width:0; overflow-wrap:anywhere; line-height:1.5; }
        @media (min-width: 992px) {
            .mf-footer-columns .mf-footer-brand { flex:0 0 30%; max-width:30%; }
            .mf-footer-columns .mf-footer-explore { flex:0 0 17%; max-width:17%; }
            .mf-footer-columns .mf-footer-account { flex:0 0 13%; max-width:13%; }
            .mf-footer-columns .mf-footer-company { flex:0 0 16%; max-width:16%; }
            .mf-footer-columns .mf-footer-contact { flex:0 0 24%; max-width:24%; font-size:.93rem; }
        }
    </style>
    <!-- Footer -->
    <footer class="bg-dark text-light py-5 mt-5">
        <div class="container">
            <div class="row mf-footer-columns">
                <div class="col-lg-4 mb-4 mf-footer-brand">
                    <div class="d-flex align-items-center mb-3">
                        <div style="width:44px;height:44px;background:linear-gradient(135deg,#059669,#0891b2);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;" class="me-3">
                            <i class="fas fa-brain text-white"></i>
                        </div>
                        <div>
                            <h5 class="mb-0">Mental<span style="color:#34d399">Fitness</span> Lab</h5>
                            <small class="text-muted" style="font-size:0.65rem;letter-spacing:0.1em;text-transform:uppercase;">Train Your Mind</small>
                        </div>
                    </div>
                    <p class="mb-3">Practice happiness daily with our ebook, audiobook, affirmations, meditation audio, sleep support, and practical mind-training tools.</p>
                    <p class="small text-muted mb-3"><strong>Practicing Happiness</strong> guides the experience: emotional resilience, positive self-talk, and simple routines you can return to every day.</p>
                    <a href="{{ route('about') }}" class="footer-link small fw-semibold">Read more about our mission <i class="fas fa-arrow-right ms-1"></i></a>
                    <div class="my-3">
                        <div class="small fw-bold text-light mb-2">Listen on mobile or the web</div>
                        <a href="https://play.google.com/store/apps/details?id=com.myweb.mental_fitness" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light mb-2 me-2"><i class="fab fa-google-play me-1"></i> Android — Google Play</a>
                        <a href="{{ route('account.library') }}" class="btn btn-sm btn-outline-light mb-2"><i class="fas fa-book-open me-1"></i> My Library / Web Player</a>
                        <a href="https://testflight.apple.com/join/BsXGCNfv" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light mb-2 me-2"><i class="fab fa-apple me-1"></i> iPhone — Install TestFlight Beta</a>
                    </div>

                    <div class="d-flex gap-3">
                        <a href="#" class="text-light fs-4"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-light fs-4"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-light fs-4"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-light fs-4"><i class="fab fa-youtube"></i></a>
                        <a href="#" class="text-light fs-4"><i class="fab fa-spotify"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 mb-4 mf-footer-explore">
                    <h6 class="text-primary mb-3">Explore</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="{{ route('products') }}" class="footer-link">Store</a></li>
                        <li class="mb-2"><a href="{{ route('audio.catalog') }}" class="footer-link">Mental Wellness Audio</a></li>
                        <li class="mb-2"><a href="{{ route('subscription') }}" class="footer-link">Subscription Plans</a></li>
                        <li class="mb-2"><a href="{{ route('blog') }}" class="footer-link">Mental Fitness Blog</a></li>
                        <li class="mb-2"><a href="{{ route('products', ['categoryId' => 2]) }}" class="footer-link">Sleep Aid Music</a></li>
                        <li class="mb-2"><a href="{{ route('products', ['categoryId' => 4]) }}" class="footer-link">Binaural Beats</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-4 mb-4 mf-footer-account">
                    <h6 class="text-primary mb-3">Account</h6>
                    <ul class="list-unstyled">
                        @guest
                            <li class="mb-2"><a href="{{ route('login') }}" class="footer-link">Login</a></li>
                            <li class="mb-2"><a href="{{ route('register') }}" class="footer-link">Register</a></li>
                        @else
                            <li class="mb-2"><a href="{{ route('account.dashboard') }}" class="footer-link">My Dashboard</a></li>
                            <li class="mb-2"><a href="{{ route('account.library') }}" class="footer-link">My Library</a></li>
                        @endguest
                        <li class="mb-2"><a href="{{ route('cart') }}" class="footer-link">Cart</a></li>
                        <li class="mb-2"><a href="{{ route('contact') }}" class="footer-link">Support</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-4 mb-4 mf-footer-company">
                    <h6 class="text-primary mb-3">Company</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="{{ route('about') }}" class="footer-link">About Us</a></li>
                        <li class="mb-2"><a href="{{ route('contact') }}" class="footer-link">Contact</a></li>
                        <li class="mb-2"><a href="{{ route('legal.privacy') }}" class="footer-link">Privacy Policy</a></li>
                        <li class="mb-2"><a href="#cookie-settings" class="footer-link" data-mf-cookie-settings>Cookie Settings</a></li>
                        <li class="mb-2"><a href="{{ route('legal.terms') }}" class="footer-link">Terms of Service</a></li>
                        <li class="mb-2"><a href="{{ route('legal.refund') }}" class="footer-link">Refund Policy</a></li>
                        <li class="mb-2"><a href="{{ route('legal.delete-account') }}" class="footer-link">Delete Account</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 mf-footer-contact">
                    <h6 class="text-primary mb-3" id="contact">Contact Info</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2 d-flex align-items-start gap-2">
                            <i class="fas fa-building text-muted"></i>
                            <span class="text-light">MYWEB SOLUTIONS</span>
                        </li>
                        <li class="mb-2 d-flex align-items-start gap-2">
                            <i class="fas fa-envelope"></i>
                            <a href="mailto:info@mentalfitness.store" class="text-light text-decoration-none">info@mentalfitness.store</a>
                        </li>
                        <li class="mb-2 d-flex align-items-start gap-2">
                            <i class="fas fa-phone"></i>
                            <a href="tel:+919937253528" class="text-light text-decoration-none">+91 9937253528</a>
                        </li>
                        <li class="mb-2 d-flex align-items-start gap-2">
                            <i class="fas fa-clock"></i>
                            <span class="text-light">Mon–Sat, 10 AM–6 PM IST</span>
                        </li>
                        <li class="mb-2 d-flex align-items-start gap-2">
                            <i class="fas fa-globe"></i>
                            <a href="https://mentalfitness.store" class="text-light text-decoration-none">mentalfitness.store</a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; {{ date('Y') }} Mental Fitness Lab. All rights reserved.</p>
                    <p class="mb-0 small text-muted mt-1">A product of <strong>MYWEB SOLUTIONS</strong></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="d-flex justify-content-md-end gap-3">
                        <i class="fab fa-cc-visa fa-2x text-muted"></i>
                        <i class="fab fa-cc-mastercard fa-2x text-muted"></i>
                        <i class="fab fa-cc-paypal fa-2x text-muted"></i>
                        <i class="fab fa-cc-stripe fa-2x text-muted"></i>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @livewireScripts
    @stack('scripts')
    <!-- AI Chat Support Widget -->
<!-- Organization: Mental Fitness Lab -->
<script>
(function() {
    var script = document.createElement('script');
    script.src = 'https://ai-chat.support/widget/mental-fitness/script.js';
    script.async = true;
    document.head.appendChild(script);
})();
</script>
@include('partials.marketing-tracking')
</body>
</html>
