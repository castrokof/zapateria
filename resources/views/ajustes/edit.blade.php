@extends('layouts.app')
@section('title', 'Ajustes')

@section('content')
@php($cerrados = array_map('intval', array_filter(explode(',', (string) $ajustes['dias_cerrado']), 'strlen')))
<form method="POST" action="{{ route('ajustes.update') }}" class="card">
    @csrf @method('PUT')
    <h2>Datos del negocio</h2>
    <p class="muted" style="font-size:.85rem;margin-top:0">Aparecen en la remisión, en los mensajes de WhatsApp y en el calendario.</p>
    <label for="nombre">Nombre de la zapatería *</label><input id="nombre" name="nombre" value="{{ old('nombre', $ajustes['nombre']) }}" required>
    <label for="eslogan">Eslogan</label><input id="eslogan" name="eslogan" value="{{ old('eslogan', $ajustes['eslogan']) }}">
    <label for="propietarios">Propietarios (uno por línea, con cédula)</label><textarea id="propietarios" name="propietarios">{{ old('propietarios', $ajustes['propietarios']) }}</textarea>
    <label for="direccion">Dirección *</label><input id="direccion" name="direccion" value="{{ old('direccion', $ajustes['direccion']) }}" required>
    <div class="f2">
        <div><label for="ciudad">Ciudad *</label><input id="ciudad" name="ciudad" value="{{ old('ciudad', $ajustes['ciudad']) }}" required></div>
        <div><label for="telefono">Teléfono / WhatsApp *</label><input id="telefono" name="telefono" value="{{ old('telefono', $ajustes['telefono']) }}" required></div>
    </div>
    <label for="horario">Horario</label><input id="horario" name="horario" value="{{ old('horario', $ajustes['horario']) }}">
    <label>Días cerrado</label>
    <div class="chips" style="flex-wrap:wrap">
        @foreach ([1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom'] as $n => $t)
            <label class="chip check" style="margin:0"><input type="checkbox" name="dias_cerrado[]" value="{{ $n }}" @checked(in_array($n, $cerrados))> {{ $t }}</label>
        @endforeach
    </div>
    <div class="f2">
        <div><label for="hora_entrega">Hora de entrega por defecto</label><input type="time" id="hora_entrega" name="hora_entrega" value="{{ old('hora_entrega', $ajustes['hora_entrega']) }}"></div>
        <div><label for="consecutivo_inicial">Remisión inicial N°</label><input type="number" id="consecutivo_inicial" name="consecutivo_inicial" value="{{ old('consecutivo_inicial', $ajustes['consecutivo_inicial']) }}"></div>
    </div>
    <label for="servicios">Servicios (pie de la remisión)</label><textarea id="servicios" name="servicios">{{ old('servicios', $ajustes['servicios']) }}</textarea>
    <label for="condiciones">Condiciones de la remisión</label><textarea id="condiciones" name="condiciones">{{ old('condiciones', $ajustes['condiciones']) }}</textarea>
    <button class="btn block" style="margin-top:14px">Guardar datos</button>
</form>

<form method="POST" action="{{ route('ajustes.password') }}" class="card">
    @csrf @method('PUT')
    <h2>Cambiar mi contraseña</h2>
    <label for="actual">Contraseña actual</label><input type="password" id="actual" name="actual" autocomplete="current-password" required>
    <label for="password">Nueva contraseña</label><input type="password" id="password" name="password" autocomplete="new-password" required minlength="6">
    <label for="password_confirmation">Repetir nueva contraseña</label><input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
    <button class="btn block" style="margin-top:14px">Cambiar contraseña</button>
</form>

<section class="card">
    <h2>Usuarios</h2>
    <ul class="list">
        @foreach ($usuarios as $u)
            <li style="padding:8px 0"><b>{{ $u->name }}</b> <span class="muted">· usuario: {{ $u->usuario }}</span></li>
        @endforeach
    </ul>
    @if (auth()->user()->rol === 'admin')
    <details style="margin-top:8px">
        <summary class="btn sm sec">＋ Agregar usuario</summary>
        <form method="POST" action="{{ route('ajustes.usuario') }}">
            @csrf
            <label for="u-name">Nombre</label><input id="u-name" name="name" required>
            <label for="u-usuario">Usuario (sin espacios)</label><input id="u-usuario" name="usuario" autocapitalize="none" required>
            <label for="u-pass">Contraseña</label><input id="u-pass" name="password" type="password" minlength="6" required>
            <button class="btn block" style="margin-top:12px">Crear usuario</button>
        </form>
    </details>
    @endif
</section>

<section class="card">
    <h2>Enlace del calendario</h2>
    <p class="muted" style="font-size:.85rem;margin-top:0">Si compartió por error el enlace de suscripción del calendario, genere uno nuevo.</p>
    <form method="POST" action="{{ route('ajustes.feed') }}" onsubmit="return confirm('El enlace anterior dejará de funcionar. ¿Continuar?')">
        @csrf<button class="btn ghost block">Generar nuevo enlace</button>
    </form>
</section>

<form method="POST" action="{{ route('logout') }}">
    @csrf<button class="btn bad block">Cerrar sesión</button>
</form>
@endsection
