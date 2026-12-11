@extends('layouts.app')
@section('title', 'Trabajos')

@section('content')
<form method="GET" style="margin-bottom:10px">
    <input type="hidden" name="estado" value="{{ $estado }}">
    <input type="search" name="q" value="{{ $q }}" placeholder="🔎 Buscar por N°, cliente, teléfono o trabajo">
</form>

@php($filtros = ['abiertos' => 'En taller', 'atrasados' => 'Atrasados', 'recibido' => 'Recibidos', 'en_proceso' => 'En proceso', 'listo' => 'Listos', 'entregado' => 'Entregados', 'cancelado' => 'Cancelados', 'todos' => 'Todos'])
<div class="chips">
    @foreach ($filtros as $k => $t)
        <a class="chip {{ $estado === $k ? 'on' : '' }}" href="{{ route('ordenes.index', array_filter(['estado' => $k, 'q' => $q])) }}">{{ $t }}</a>
    @endforeach
</div>

<section class="card">
    @if ($ordenes->isEmpty())
        <div class="empty">No hay trabajos con este filtro.<br><br><a class="btn" href="{{ route('ordenes.create') }}">＋ Nuevo trabajo</a></div>
    @else
        <ul class="list">
            @foreach ($ordenes as $orden)
                @include('partials.orden-item', ['orden' => $orden])
            @endforeach
        </ul>
    @endif
</section>

@if ($ordenes->hasPages())
<div class="pag">
    @if ($ordenes->previousPageUrl())<a class="btn sec" href="{{ $ordenes->previousPageUrl() }}">← Anterior</a>@else<span></span>@endif
    <span class="muted" style="align-self:center">{{ $ordenes->currentPage() }} / {{ $ordenes->lastPage() }}</span>
    @if ($ordenes->nextPageUrl())<a class="btn sec" href="{{ $ordenes->nextPageUrl() }}">Siguiente →</a>@else<span></span>@endif
</div>
@endif
@endsection
