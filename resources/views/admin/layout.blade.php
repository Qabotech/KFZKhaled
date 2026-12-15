<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Verwaltung') – {{ config('shop.name') }}</title>
    @vite('resources/css/admin.css')
</head>

<body class="admin">
    <header class="admin-header">
        <a class="admin-brand" href="{{ url('/admin') }}">{{ config('shop.name') }} · Verwaltung</a>
        @auth
            <nav class="admin-nav" aria-label="Verwaltung">
                <a href="{{ route('admin.appointments.index') }}" @class(['is-active' => request()->routeIs('admin.appointments.*')])>Termine</a>
                @if (Route::has('admin.blocked-slots.index'))
                    <a href="{{ route('admin.blocked-slots.index') }}" @class(['is-active' => request()->routeIs('admin.blocked-slots.*')])>Sperrzeiten</a>
                @endif
                <a href="{{ route('admin.booking-hours.edit') }}" @class(['is-active' => request()->routeIs('admin.booking-hours.*')])>Terminzeiten</a>
                <a href="{{ route('admin.opening-hours.edit') }}" @class(['is-active' => request()->routeIs('admin.opening-hours.*')])>Öffnungszeiten</a>
                @if (Route::has('admin.services.index'))
                    <a href="{{ route('admin.services.index') }}" @class(['is-active' => request()->routeIs('admin.services.*')])>Leistungen</a>
                @endif
                <a href="{{ route('admin.popups.index') }}" @class(['is-active' => request()->routeIs('admin.popups.*')])>Popups</a>
                <a href="{{ route('admin.statistics') }}" @class(['is-active' => request()->routeIs('admin.statistics')])>Statistik</a>
                <form method="POST" action="{{ route('admin.logout') }}" class="admin-logout">
                    @csrf
                    <button type="submit">Abmelden</button>
                </form>
            </nav>
        @endauth
    </header>

    <main class="admin-main">
        @if (session('status'))
            <p class="admin-flash" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="admin-errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>

</html>
