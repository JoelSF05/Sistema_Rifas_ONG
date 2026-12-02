<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rifas solidarias | Uj Maya')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ujmaya-favi.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="@yield('body-class')">
<header class="site-header">
    <div class="header-inner">
        <div class="brand-row" aria-label="Lumina y Uj Maya ONGD">
            <div class="identity-lockup" aria-label="Lumina, Equipo juvenil de Uj Maya">
                <div class="brand brand-lumina">
                    @if (file_exists(public_path(config('rifas.logo_lumina'))))
                        <img src="{{ asset(config('rifas.logo_lumina')) }}" alt="Logo de Lumina">
                    @else
                        <span class="brand-placeholder">Lumina</span>
                    @endif
                </div>
                <div class="identity-copy lumina-copy">
                    <strong>Lumina</strong>
                    <span>Equipo juvenil</span>
                    <em>de Uj Maya</em>
                </div>
            </div>
            <div class="identity-lockup ujmaya-lockup" aria-label="Uj Maya ONGD">
                <div class="brand brand-ujmaya">
                    @if (file_exists(public_path(config('rifas.logo_ujmaya'))))
                        <img src="{{ asset(config('rifas.logo_ujmaya')) }}" alt="Logo de Uj Maya">
                    @else
                        <span class="brand-placeholder">Uj Maya</span>
                    @endif
                </div>
                <div class="identity-copy ujmaya-copy">
                    <strong>Uj Maya</strong>
                    <span>ONGD</span>
                </div>
            </div>
        </div>
        @hasSection('header-action')
            @yield('header-action')
        @else
            @if (request()->routeIs('inicio'))
                <a class="button button-light" href="{{ route('admin.dashboard') }}">Panel administrador</a>
            @else
                <a class="button button-light" href="{{ route('inicio') }}">Volver al inicio</a>
            @endif
        @endif
    </div>
</header>

<main class="container">
    @if (session('estado'))
        <div class="alert" role="status">{{ session('estado') }}</div>
    @endif
    @if (session('alerta'))
        <div class="alert" role="alert">{{ session('alerta') }}</div>
    @endif
    @yield('content')
</main>

<footer class="footer">Lumina &middot; Equipo juvenil de Uj Maya &middot; Uj Maya ONGD</footer>
</body>
</html>
