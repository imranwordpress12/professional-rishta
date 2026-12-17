<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — '.config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <aside class="col-lg-3 col-xl-2 admin-sidebar p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="pb-3 mb-3 border-bottom border-secondary d-flex align-items-center gap-2">
                        <img src="{{ asset('images/a5ec1f4d-6400-430a-9b0c-9cbb37a34f5a.jfif') }}" class="public-brand-logo" alt="">
                        <div>
                            <div class="fw-bold text-white">{{ config('app.name') }}</div>
                            <small class="text-gold">Admin Panel</small>
                        </div>
                    </div>

                    <nav class="nav flex-column gap-1">
                        <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-bar-chart-line"></i> Dashboard
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <i class="bi bi-people"></i> Users & Approvals
                        </a>
                        <a href="{{ route('admin.packages.index') }}" class="admin-nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
                            <i class="bi bi-box-seam"></i> Packages
                        </a>
                        <a href="{{ route('admin.cities.index') }}" class="admin-nav-link {{ request()->routeIs('admin.cities.*') ? 'active' : '' }}">
                            <i class="bi bi-geo-alt"></i> Cities
                        </a>
                        <a href="{{ route('admin.castes.index') }}" class="admin-nav-link {{ request()->routeIs('admin.castes.*') ? 'active' : '' }}">
                            <i class="bi bi-tags"></i> Castes / Communities
                        </a>
                        <a href="{{ route('admin.services.index') }}" class="admin-nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
                            <i class="bi bi-grid"></i> Services
                        </a>
                        <a href="{{ route('admin.queries.index') }}" class="admin-nav-link {{ request()->routeIs('admin.queries.*') ? 'active' : '' }}">
                            <i class="bi bi-chat-dots"></i> Query Conversations
                        </a>
                        <a href="{{ route('admin.reviews.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                            <i class="bi bi-star"></i> Reviews
                        </a>
                        <a href="{{ route('admin.success-stories.index') }}" class="admin-nav-link {{ request()->routeIs('admin.success-stories.*') ? 'active' : '' }}">
                            <i class="bi bi-award"></i> Success Stories
                        </a>
                        <a href="{{ route('admin.settings.edit') }}" class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                            <i class="bi bi-gear"></i> Contact Settings
                        </a>
                    </nav>
                </div>

                <div class="pt-3 border-top border-secondary mt-4">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm w-100">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </button>
                    </form>
                </div>
            </aside>

            <main class="col-lg-9 col-xl-10 p-4 admin-main-surface min-vh-100">
                @include('partials.alerts')
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
