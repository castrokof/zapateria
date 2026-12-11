@extends('layouts.app')
@section('title', 'Clientes')

@section('content')
<form method="GET" style="margin-bottom:10px">
    <input type="search" name="q" value="{{ $q }}" placeholder="🔎 Buscar por nombre, teléfono o cédula">
</form>
<section class="card">
    @if ($clientes->isEmpty())
        <div class="empty">No hay clientes{{ $q ? ' con esa búsqueda' : ' todavía' }}.</div>
    @else
        <ul class="list">
            @foreach ($clientes as $c)
                <li><a class="row-link" href="{{ route('clientes.show', $c) }}">
                    <div class="date-chip" style="font-size:1.1rem;padding:10px 0">{{ mb_substr($c->nombre, 0, 1) }}</div>
                    <div class="main"><b>{{ $c->nombre }}</b><small>📞 {{ $c->telefono }}</small></div>
                    <div class="side"><small>{{ $c->ordenes_count }} trabajo(s)</small></div>
                </a></li>
            @endforeach
        </ul>
    @endif
</section>
@if ($clientes->hasPages())
<div class="pag">
    @if ($clientes->previousPageUrl())<a class="btn sec" href="{{ $clientes->previousPageUrl() }}">← Anterior</a>@else<span></span>@endif
    @if ($clientes->nextPageUrl())<a class="btn sec" href="{{ $clientes->nextPageUrl() }}">Siguiente →</a>@endif
</div>
@endif
@endsection
