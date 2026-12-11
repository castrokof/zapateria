@extends('layouts.app')
@section('title', 'Editar cliente')
@section('back', route('clientes.show', $cliente))

@section('content')
<form method="POST" action="{{ route('clientes.update', $cliente) }}" class="card">
    @csrf @method('PUT')
    <label for="nombre">Nombre *</label><input id="nombre" name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required>
    <label for="telefono">Teléfono / WhatsApp *</label><input id="telefono" name="telefono" type="tel" value="{{ old('telefono', $cliente->telefono) }}" required>
    <label for="documento">Cédula / NIT</label><input id="documento" name="documento" value="{{ old('documento', $cliente->documento) }}">
    <label for="direccion">Dirección</label><input id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion) }}">
    <label for="ciudad">Ciudad</label><input id="ciudad" name="ciudad" value="{{ old('ciudad', $cliente->ciudad) }}">
    <label for="notas">Notas (talla, preferencias…)</label><textarea id="notas" name="notas">{{ old('notas', $cliente->notas) }}</textarea>
    <button class="btn block" style="margin-top:14px">Guardar</button>
</form>
@endsection
