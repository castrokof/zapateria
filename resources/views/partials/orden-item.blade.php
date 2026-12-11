@php($late = $orden->atrasada)
@php($esHoy = $orden->fecha_entrega->isToday())
<li>
    <a class="row-link" href="{{ route('ordenes.show', $orden) }}">
        <div class="date-chip {{ $late ? 'late' : ($esHoy ? 'today' : '') }}">
            <b>{{ $orden->fecha_entrega->format('j') }}</b>
            <span>{{ $orden->fecha_entrega->translatedFormat('M') }}</span>
        </div>
        <div class="main">
            <b>#{{ $orden->numero }} · {{ $orden->cliente->nombre }}</b>
            <small>{{ $orden->resumen }}</small>
            <small>
                <span class="badge e-{{ $orden->estado }}">{{ $orden->estado_nombre }}</span>
                @if ($late)<span class="badge late">Atrasado</span>@endif
                @if (in_array($orden->estado, \App\Models\Orden::ABIERTOS)) {{ \App\Support\Formato::hora($orden->entrega) }} @endif
            </small>
        </div>
        <div class="side">
            <div><b>@pesos($orden->total)</b></div>
            @if ($orden->saldo > 0)
                <small style="color:var(--bad)">Debe @pesos($orden->saldo)</small>
            @else
                <small style="color:var(--ok)">Pagado ✓</small>
            @endif
        </div>
    </a>
</li>
