@extends('layouts.app')
@section('title', 'Inicio')

@section('content')
<p class="muted" style="margin:4px 2px 10px">Hola, {{ auth()->user()->name }} · {{ ucfirst(today()->translatedFormat('l j \d\e F')) }}</p>

<div class="kpis">
    <a class="kpi b-warn" href="{{ route('calendario.index') }}">
        <div class="v">{{ $kpi['hoy'] }}</div><div class="l">Entregas hoy</div>
    </a>
    <a class="kpi b-bad" href="{{ route('ordenes.index', ['estado' => 'atrasados']) }}">
        <div class="v">{{ $kpi['atrasados'] }}</div><div class="l">Atrasados</div>
    </a>
    <a class="kpi b-info" href="{{ route('ordenes.index', ['estado' => 'abiertos']) }}">
        <div class="v">{{ $kpi['pendientes'] }}</div><div class="l">En taller</div>
    </a>
    <a class="kpi b-ok" href="{{ route('ordenes.index', ['estado' => 'listo']) }}">
        <div class="v">{{ $kpi['listos'] }}</div><div class="l">Listos para entregar</div>
    </a>
    <div class="kpi b-brand">
        <div class="v">@pesos($kpi['cobrado_hoy'])</div><div class="l">Cobrado hoy</div>
    </div>
    <div class="kpi b-brand">
        <div class="v">@pesos($kpi['cobrado_mes'])</div><div class="l">Cobrado este mes</div>
    </div>
    <a class="kpi b-bad" href="{{ route('ordenes.index', ['estado' => 'abiertos']) }}">
        <div class="v">@pesos($kpi['por_cobrar'])</div><div class="l">Saldo por cobrar</div>
    </a>
    <div class="kpi">
        <div class="v">{{ $kpi['trabajos_mes'] }}</div><div class="l">Trabajos del mes · @pesos($kpi['vendido_mes'])</div>
    </div>
</div>

<div class="grid cols-2">
    <section class="card">
        <h2>Próximas entregas <a class="btn sm sec" href="{{ route('calendario.index') }}">Calendario</a></h2>
        @if ($proximas->isEmpty())
            <div class="empty">No hay trabajos pendientes 🎉</div>
        @else
            <ul class="list">
                @foreach ($proximas as $orden)
                    @include('partials.orden-item', ['orden' => $orden])
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card">
        @php($max = max(1, $ingresos->max('valor')))
        @php($total14 = $ingresos->sum('valor'))
        <h2>Ingresos últimos 14 días <small class="num">@pesos($total14)</small></h2>
        <div class="bars" role="img" aria-label="Ingresos por día de los últimos 14 días">
            @foreach ($ingresos as $d)
                <div class="b" tabindex="0">
                    <span style="height: {{ $d['valor'] > 0 ? max(2, round($d['valor'] / $max * 100)) : 0 }}%"></span>
                    <div class="tip">{{ ucfirst($d['fecha']->translatedFormat('D j M')) }}: @pesos($d['valor'])</div>
                </div>
            @endforeach
        </div>
        <div class="bars-x">
            @foreach ($ingresos as $d)<span>{{ $d['fecha']->format('j') }}</span>@endforeach
        </div>
        <details style="margin-top:8px">
            <summary class="muted" style="cursor:pointer;font-size:.85rem">Ver como tabla</summary>
            <table class="tbl" style="margin-top:6px">
                @foreach ($ingresos->reverse() as $d)
                    <tr><td>{{ ucfirst($d['fecha']->translatedFormat('l j \d\e F')) }}</td><td class="r">@pesos($d['valor'])</td></tr>
                @endforeach
            </table>
        </details>

        <h3 style="margin-top:16px">Cobrado este mes por medio de pago</h3>
        @php($maxM = max(1, $porMetodo->max() ?? 1))
        @forelse ($porMetodo as $metodo => $valor)
            <div style="margin:8px 0">
                <div style="display:flex;justify-content:space-between;font-size:.9rem"><span>{{ \App\Models\Abono::METODOS[$metodo] ?? $metodo }}</span><b class="num">@pesos($valor)</b></div>
                <div class="meter"><span style="width: {{ round($valor / $maxM * 100) }}%"></span></div>
            </div>
        @empty
            <div class="empty">Sin pagos este mes.</div>
        @endforelse
    </section>
</div>

@if ($atrasadas->isNotEmpty())
<section class="card">
    <h2>⚠️ Trabajos atrasados</h2>
    <ul class="list">
        @foreach ($atrasadas as $orden)
            @include('partials.orden-item', ['orden' => $orden])
        @endforeach
    </ul>
</section>
@endif

<p class="muted" style="text-align:center;font-size:.8rem">{{ $kpi['clientes'] }} clientes registrados</p>
@endsection
