<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#7a4a22">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ $negocio['nombre'] }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
</head>
<body>
<header class="top">
    @hasSection('back')
        <a class="icon-btn" href="@yield('back')" aria-label="Volver">←</a>
    @else
        <div class="logo" aria-hidden="true">👞</div>
    @endif
    <div class="t">
        <b>@yield('title', $negocio['nombre'])</b>
        <small>{{ $negocio['nombre'] }}</small>
    </div>
    @yield('top-actions')
    <a class="icon-btn" href="{{ route('ajustes.edit') }}" aria-label="Ajustes">⚙️</a>
</header>

<main class="wrap">
    @if (session('ok'))
        <div class="alert ok">✓ {{ session('ok') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert bad">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif
    @yield('content')
</main>

<nav class="nav">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}"><span class="i">📊</span>Inicio</a>
    <a href="{{ route('ordenes.index') }}" class="{{ request()->routeIs('ordenes.index','ordenes.show','ordenes.edit') ? 'on' : '' }}"><span class="i">🧾</span>Trabajos</a>
    <a href="{{ route('ordenes.create') }}" class="fab {{ request()->routeIs('ordenes.create') ? 'on' : '' }}"><span class="i">＋</span>Nuevo</a>
    <a href="{{ route('calendario.index') }}" class="{{ request()->routeIs('calendario.*') ? 'on' : '' }}"><span class="i">📅</span>Entregas</a>
    <a href="{{ route('clientes.index') }}" class="{{ request()->routeIs('clientes.*') ? 'on' : '' }}"><span class="i">👥</span>Clientes</a>
</nav>

<script src="{{ asset('js/app.js') }}?v=3" defer></script>
@stack('scripts')
</body>
</html>
