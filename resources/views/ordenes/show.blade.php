@extends('layouts.app')
@section('title', 'Remisión #'.$orden->numero)
@section('back', route('ordenes.index'))

@section('content')
@php
    $sugerido = request('nuevo') ? 'remision' : request('whatsapp');
    $F = \App\Support\Formato::class;
@endphp

@if ($sugerido && isset($mensajes[$sugerido]))
    <a class="btn wa block" style="margin-bottom:12px;font-size:1.05rem" href="{{ $mensajes[$sugerido]['url'] }}" target="_blank" rel="noopener">
        🟢 Enviar por WhatsApp: {{ $mensajes[$sugerido]['titulo'] }}
    </a>
@endif

<section class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
        <div>
            <span class="badge e-{{ $orden->estado }}">{{ $orden->estado_nombre }}</span>
            @if ($orden->atrasada)<span class="badge late">Atrasado</span>@endif
            <h1 style="margin-top:6px">{{ $orden->cliente->nombre }}</h1>
            <div class="muted">📞 <a href="tel:{{ $orden->cliente->telefono }}">{{ $orden->cliente->telefono }}</a>
                @if ($orden->cliente->documento) · CC/NIT {{ $orden->cliente->documento }} @endif
            </div>
            <a href="{{ route('clientes.show', $orden->cliente) }}" style="font-size:.85rem">Ver historial del cliente →</a>
        </div>
        <div style="text-align:right">
            <div class="muted" style="font-size:.8rem">N°</div>
            <div class="num" style="font-size:1.4rem;font-weight:700;color:var(--bad)">{{ $orden->numero }}</div>
            <div class="muted" style="font-size:.8rem">{{ $orden->fecha_recibido->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="alert {{ $orden->atrasada ? 'bad' : 'warn' }}" style="margin:12px 0 0">
        📅 <b>Entrega:</b> {{ ucfirst($F::fechaLarga($orden->entrega, true)) }}, {{ $F::hora($orden->entrega) }}
        @if ($orden->entregado_at)<br>✓ Entregado el {{ $orden->entregado_at->format('d/m/Y g:i a') }}@endif
    </div>
</section>

<section class="card">
    <table class="tbl">
        <thead><tr><th>Cant.</th><th>Descripción</th><th class="r">Valor</th></tr></thead>
        <tbody>
        @foreach ($orden->items as $item)
            <tr><td class="num">{{ $item->cantidad }}</td><td>{{ $item->descripcion }}</td><td class="r">@pesos($item->valor)</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="totales" style="margin-top:10px">
        <span>Total</span><b>@pesos($orden->total)</b>
        <span>Abonado</span><span>@pesos($orden->abonado)</span>
        <span class="big">Saldo</span><span class="big" style="color:{{ $orden->saldo > 0 ? 'var(--bad)' : 'var(--ok)' }}">@pesos($orden->saldo)</span>
    </div>
    @if ($orden->notas)
        <p style="margin:12px 0 0;white-space:pre-line"><b>Observaciones:</b> {{ $orden->notas }}</p>
    @endif
</section>

{{-- Cambiar estado --}}
@if (in_array($orden->estado, \App\Models\Orden::ABIERTOS))
<section class="card">
    <h2>Estado del trabajo</h2>
    <div class="btns">
        @if ($orden->estado === 'recibido')
            <form method="POST" action="{{ route('ordenes.estado', $orden) }}" style="flex:1">@csrf @method('PATCH')
                <input type="hidden" name="estado" value="en_proceso"><button class="btn sec block">🔨 En proceso</button></form>
        @endif
        @if ($orden->estado !== 'listo')
            <form method="POST" action="{{ route('ordenes.estado', $orden) }}" style="flex:1">@csrf @method('PATCH')
                <input type="hidden" name="estado" value="listo"><button class="btn ok block">✓ Listo</button></form>
        @endif
    </div>
    <form method="POST" action="{{ route('ordenes.estado', $orden) }}" style="margin-top:10px" onsubmit="return confirm('¿Marcar como ENTREGADO al cliente?')">
        @csrf @method('PATCH')
        <input type="hidden" name="estado" value="entregado">
        @if ($orden->saldo > 0)
            <label class="check"><input type="checkbox" name="cobrar_saldo" value="1" checked> Cobrar saldo de @pesos($orden->saldo) al entregar</label>
            <select name="metodo" style="margin:6px 0">
                @foreach (\App\Models\Abono::METODOS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
            </select>
        @endif
        <button class="btn block">📦 Entregar trabajo</button>
    </form>
</section>
@endif

{{-- WhatsApp --}}
<section class="card">
    <h2>Enviar por WhatsApp</h2>
    <div class="wa-list">
        @foreach ($mensajes as $tipo => $m)
            <a href="{{ $m['url'] }}" target="_blank" rel="noopener" class="{{ $sugerido === $tipo ? 'sug' : '' }}">
                <span class="i">✆</span><span>{{ $m['titulo'] }}</span>
            </a>
        @endforeach
    </div>
    <p class="muted" style="font-size:.8rem;margin:8px 0 0">La remisión incluye el enlace para ver/descargar el comprobante y la invitación de entrega para el calendario del cliente.</p>
</section>

{{-- Pagos --}}
<section class="card">
    <h2>Abonos y pagos</h2>
    @if ($orden->abonos->isEmpty())
        <p class="muted">Aún no hay abonos.</p>
    @else
        <ul class="list">
            @foreach ($orden->abonos as $abono)
                <li style="display:flex;align-items:center;gap:8px;padding:8px 0">
                    <div style="flex:1">
                        <b class="num">@pesos($abono->valor)</b> · {{ $abono->metodo_nombre }}
                        <div class="muted" style="font-size:.8rem">{{ $abono->fecha->format('d/m/Y g:i a') }}{{ $abono->nota ? ' · '.$abono->nota : '' }}{{ $abono->user ? ' · '.$abono->user->name : '' }}</div>
                    </div>
                    <form method="POST" action="{{ route('abonos.destroy', [$orden, $abono]) }}" onsubmit="return confirm('¿Eliminar este abono?')">
                        @csrf @method('DELETE')<button class="btn sm ghost" aria-label="Eliminar abono">🗑</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($orden->saldo > 0 && $orden->estado !== 'cancelado')
        <form method="POST" action="{{ route('abonos.store', $orden) }}" style="margin-top:8px">
            @csrf
            <div class="f2">
                <div><label for="valor">Nuevo abono</label><input id="valor" name="valor" class="dinero" inputmode="numeric" placeholder="$" required></div>
                <div><label for="metodo-ab">Medio</label>
                    <select id="metodo-ab" name="metodo">@foreach (\App\Models\Abono::METODOS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach</select></div>
            </div>
            <div class="btns" style="margin-top:8px">
                <button type="button" class="btn sec" onclick="document.getElementById('valor').value='{{ number_format($orden->saldo, 0, ',', '.') }}'">Saldo completo</button>
                <button class="btn">Registrar abono</button>
            </div>
        </form>
    @endif
</section>

{{-- Calendario y remisión --}}
<section class="card">
    <h2>Remisión y calendario</h2>
    <div class="btns">
        <a class="btn sec" href="{{ route('publico.remision', $orden->token) }}" target="_blank">🧾 Ver remisión</a>
        <a class="btn sec" href="{{ route('ordenes.imprimir', $orden) }}" target="_blank">🖨 Imprimir / PDF</a>
        <button type="button" class="btn sec" data-copiar="{{ route('publico.remision', $orden->token) }}">🔗 Copiar enlace</button>
    </div>
    <div class="btns" style="margin-top:8px">
        <a class="btn ghost" href="{{ $googleNegocio }}" target="_blank" rel="noopener">📅 Agendar en mi Google Calendar</a>
        <a class="btn ghost" href="{{ route('ordenes.ics', $orden) }}">⬇ Archivo .ics</a>
    </div>
</section>

<div class="btns" style="margin-bottom:12px">
    <a class="btn ghost" href="{{ route('ordenes.edit', $orden) }}">✏️ Editar</a>
    @if (in_array($orden->estado, \App\Models\Orden::ABIERTOS))
        <form method="POST" action="{{ route('ordenes.estado', $orden) }}" style="flex:1" onsubmit="return confirm('¿Cancelar este trabajo?')">
            @csrf @method('PATCH')<input type="hidden" name="estado" value="cancelado">
            <button class="btn ghost block">Cancelar trabajo</button>
        </form>
    @elseif ($orden->estado !== 'recibido')
        <form method="POST" action="{{ route('ordenes.estado', $orden) }}" style="flex:1">
            @csrf @method('PATCH')<input type="hidden" name="estado" value="recibido">
            <button class="btn ghost block">↺ Reabrir</button>
        </form>
    @endif
</div>
@if (auth()->user()->rol === 'admin')
<form method="POST" action="{{ route('ordenes.destroy', $orden) }}" onsubmit="return confirm('¿ELIMINAR definitivamente la remisión {{ $orden->numero }}? Esta acción no se puede deshacer.')">
    @csrf @method('DELETE')
    <button class="btn bad sm" style="width:100%">Eliminar remisión</button>
</form>
@endif
<p class="muted" style="font-size:.75rem;text-align:center">Registrada por {{ $orden->user?->name ?? '—' }} · {{ $orden->created_at->format('d/m/Y g:i a') }}</p>
@endsection
