<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ParcelPath') — Bulk Shipping</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @stack('styles')
</head>
<body>
    @auth
    <header class="site-header">
        <div class="container">
            <a href="{{ route('dashboard') }}" class="brand">ParcelPath</a>
            <nav class="nav-links">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('bulk-uploads.index') }}">Uploads</a>
                <a href="{{ route('bulk-uploads.create') }}">New Upload</a>
                <a href="{{ route('adjustments.index') }}">Adjustments</a>
                <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary" style="padding:0.25rem 0.75rem;">Logout</button>
                </form>
            </nav>
        </div>
    </header>
    @endauth

    <main class="container" style="padding-bottom:3rem;">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <ul style="margin:0;padding-left:1.25rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
