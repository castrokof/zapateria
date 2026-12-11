<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#7a4a22">
    <title>Ingresar · {{ $negocio['nombre'] }}</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
</head>
<body style="padding:0">
<div class="login">
    <form class="card" method="POST" action="{{ url('/login') }}">
        @csrf
        <div class="logo">👞</div>
        <h1 style="text-align:center">{{ $negocio['nombre'] }}</h1>
        <p class="muted" style="text-align:center;margin-top:0">Control de trabajos</p>

        @error('usuario')<div class="alert bad">{{ $message }}</div>@enderror

        <label for="usuario">Usuario</label>
        <input id="usuario" name="usuario" value="{{ old('usuario') }}" autocomplete="username" autocapitalize="none" required autofocus>

        <label for="password">Contraseña</label>
        <input id="password" type="password" name="password" autocomplete="current-password" required>

        <button class="btn block" style="margin-top:16px">Ingresar</button>
    </form>
</div>
</body>
</html>
