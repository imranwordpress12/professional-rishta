<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Member Dashboard — '.config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
</head>
@php
    $member = auth()->user();
    $themeClass = $member?->gender === \App\Enums\Gender::Female ? 'member-theme-female' : 'member-theme-male';
@endphp
<body class="{{ $themeClass }}">
    <div class="container-fluid">
        <div class="row">
            <aside class="col-lg-3 col-xl-2 bg-white border-end p-3 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <a href="{{ route('member.dashboard') }}" class="fw-bold text-decoration-none text-brand d-flex align-items-center gap-2">
                            <img src="{{ asset('images/a5ec1f4d-6400-430a-9b0c-9cbb37a34f5a.jfif') }}" class="public-brand-logo" alt="">
                            <span>{{ config('app.name') }}</span>
                        </a>
                        <span class="badge member-badge-accent">{{ $member?->registration_number }}</span>
                    </div>

                    <div class="p-3 rounded-3 border mb-3 bg-light">
                        <div class="fw-bold small">{{ $member?->name }}</div>
                        <div class="text-muted small">{{ $member?->gender?->label() }} Member</div>
                        <div class="mt-2">
                            <span class="badge {{ $member?->status?->badgeClass() }}">{{ $member?->status?->label() }}</span>
                        </div>
                    </div>

                    <nav class="nav flex-column gap-1">
                        <a href="{{ route('member.dashboard') }}" class="member-nav-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                        <a href="{{ route('member.profile.edit') }}" class="member-nav-link {{ request()->routeIs('member.profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person-vcard"></i> My Profile & Photo
                        </a>
                        <a href="{{ route('member.search') }}" class="member-nav-link {{ request()->routeIs('member.search', 'member.profiles.show') ? 'active' : '' }}">
                            <i class="bi bi-search"></i> Search Members
                        </a>
                        <a href="{{ route('member.wishlist.index') }}" class="member-nav-link {{ request()->routeIs('member.wishlist.*') ? 'active' : '' }}">
                            <i class="bi bi-heart"></i> Wishlist
                        </a>
                        <a href="{{ route('member.requests.index') }}" class="member-nav-link {{ request()->routeIs('member.requests.*') ? 'active' : '' }}">
                            <i class="bi bi-chat-heart"></i> Requests & Connections
                        </a>
                        <a href="{{ route('member.queries.show') }}" class="member-nav-link {{ request()->routeIs('member.queries.*') ? 'active' : '' }}">
                            <i class="bi bi-headset"></i> Contact Admin
                        </a>
                        <a href="{{ route('member.success-stories.index') }}" class="member-nav-link {{ request()->routeIs('member.success-stories.*') ? 'active' : '' }}">
                            <i class="bi bi-stars"></i> Success Story
                        </a>
                        <a href="{{ route('member.password.edit') }}" class="member-nav-link {{ request()->routeIs('member.password.*') ? 'active' : '' }}">
                            <i class="bi bi-key"></i> Change Password
                        </a>
                    </nav>
                </div>

                <div class="pt-3 border-top mt-4">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </button>
                    </form>
                </div>
            </aside>

            <main class="col-lg-9 col-xl-10 p-4 member-main-surface">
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
