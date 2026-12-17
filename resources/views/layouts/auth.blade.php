<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
</head>
<body class="auth-page-surface d-flex flex-column min-vh-100">
    <nav class="navbar bg-white border-bottom shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
                <img src="{{ asset('images/a5ec1f4d-6400-430a-9b0c-9cbb37a34f5a.jfif') }}" class="public-brand-logo" alt="{{ config('app.name') }} logo">
                <span class="text-brand">{{ config('app.name') }}</span>
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Back to Home</a>
        </div>
    </nav>

    <main class="container py-5 flex-grow-1">
        @include('partials.alerts')
        @yield('content')
    </main>

    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
