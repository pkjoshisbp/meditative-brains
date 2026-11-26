<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=20261018">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=20261018">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=20261018">
    <title>Mental Fitness Lab - Admin</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    
    @livewireStyles
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/flat-no-shadows.css') }}?v=20261020b">
    <link rel="stylesheet" href="{{ asset('css/typography-20261021.css') }}?v=20261021a">
</head>
<body class="hold-transition sidebar-mini mf-admin">
<div class="wrapper">
    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <a class="nav-link" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="{{ route('admin.dashboard') }}" class="brand-link">
            <img src="{{ asset('vendor/adminlte/dist/img/AdminLTELogo.png') }}" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
            <span class="brand-text font-weight-light">Mental Fitness Lab</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item"><a href="{{ route('admin.video-studio') }}" class="nav-link {{ request()->routeIs('admin.video-studio') ? 'active' : '' }}"><i class="nav-icon fas fa-video"></i><p>Video Recording Studio</p></a></li>
                    <li class="nav-item">
                        <a href="{{ route('admin.categories') }}" class="nav-link {{ request()->routeIs('admin.categories') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tags"></i>
                            <p>Categories</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.products') }}" class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-music"></i>
                            <p>Products</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('admin.content-updates') }}" class="nav-link {{ request()->routeIs('admin.content-updates') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-bullhorn"></i>
                            <p>Content Updates</p>
                        </a>
                    </li>
                    <li class="nav-item nav-item has-treeview {{ request()->routeIs('admin.tts.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('admin.tts.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-microphone-alt"></i>
                            <p>TTS &amp; Audiobook <i class="right fas fa-angle-left"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('admin.tts.messages') }}" class="nav-link {{ request()->routeIs('admin.tts.messages') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-comment-alt"></i>
                                    <p>TTS Messages</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.tts.generator') }}" class="nav-link {{ request()->routeIs('admin.tts.generator') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-volume-up"></i>
                                    <p>Audio Generator</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.tts.products') }}" class="nav-link {{ request()->routeIs('admin.tts.products') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-box"></i>
                                    <p>TTS Products</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.tts.audiobook') }}" class="nav-link {{ request()->routeIs('admin.tts.audiobook') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-book-open"></i>
                                    <p>Audiobook Generator</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('admin.tts.attention-guides') }}" class="nav-link {{ request()->routeIs('admin.tts.attention-guides') ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-bell"></i>
                                    <p>Attention Guides</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">@yield('title', 'Dashboard')</h1>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                {{ $slot }}
            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <strong>Copyright &copy; 2025 Mental Fitness Lab.</strong> All rights reserved.
    </footer>
</div>

<!-- jQuery -->
<script src="{{ asset('vendor/adminlte/plugins/jquery/jquery.min.js') }}"></script>
<!-- Bootstrap 4 -->
<script src="{{ asset('vendor/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<!-- AdminLTE App -->
<script src="{{ asset('vendor/adminlte/dist/js/adminlte.min.js') }}"></script>

@livewireScripts
</body>
</html>
