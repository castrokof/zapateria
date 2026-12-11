@extends('layouts.app')
@section('title', $cliente->nombre)
@section('back', route('clientes.index'))

@section('content')
<section class="card">
    <h1>{{ $cliente->nombre }}</h1>
    <div class="muted">📞 <a href="tel:{{ $cliente->telefono }}">{{ $cliente->telefono }}</a>
        @if ($cliente->documento) · CC/NIT {{ $cliente->documento }}@endif</div>
    @if ($cliente->direccion)<div class="muted">📍 {{ $cliente->direccion }}{{ $cliente->ciudad ? ', '.$cliente->ciudad : '' }}</div>@endif
    @if ($cliente->notas)<p style="white-space:pre-line">{{ $cliente->notas }}</p>@endif
    <div class="totales" style="margin-top:10px">
        <span>Trabajos</span><b>{{ $ordenes->count() }}</b>
        <span>Total histórico</span><b>@pesos($ordenes->where('estado', '!=', 'cancelado')->sum('total'))</b>
        <span>Saldo pendiente</span><b style="color:{{ $saldo > 0 ? 'var(--bad)' : 'var(--ok)' }}">@pesos($saldo)</b>
    </div>
    <div class="btns" style="margin-top:12px">
        <a class="btn" href="{{ route('ordenes.create', ['cliente' => $cliente->id]) }}">＋ Nuevo trabajo</a>
        <a class="btn wa" href="https://wa.me/{{ $cliente->telefono_whatsapp }}" target="_blank" rel="noopener">WhatsApp</a>
        <a class="btn ghost" href="{{ route('clientes.edit', $cliente) }}">✏️ Editar</a>
    </div>
</section>
<section class="card">
    <h2>Historial</h2>
    @if ($ordenes->isEmpty())
        <div class="empty">Sin trabajos.</div>
    @else
        <ul class="list">
            @foreach ($ordenes as $orden)
                @php($orden->setRelation('cliente', $cliente))
                @include('partials.orden-item', ['orden' => $orden])
            @endforeach
        </ul>
    @endif
</section>
@endsection
