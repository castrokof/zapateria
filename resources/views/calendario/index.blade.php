@extends('layouts.app')
@section('title', 'Entregas')

@section('content')
@php
    $cerrados = array_map('intval', array_filter(explode(',', (string) $negocio['dias_cerrado']), 'strlen'));
    $F = \App\Support\Formato::class;
@endphp
<section class="card">
    <h2>
        <a class="btn sm sec" href="{{ route('calendario.index', ['mes' => $mes->copy()->subMonth()->format('Y-m')]) }}" aria-label="Mes anterior">‹</a>
        <span>{{ ucfirst($mes->translatedFormat('F Y')) }}</span>
        <a class="btn sm sec" href="{{ route('calendario.index', ['mes' => $mes->copy()->addMonth()->format('Y-m')]) }}" aria-label="Mes siguiente">›</a>
    </h2>
    <div class="cal">
        @foreach (['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'] as $h)<div class="h">{{ $h }}</div>@endforeach
        @for ($d = $inicio->copy(); $d->lte($fin); $d->addDay())
            @php
                $k = $d->format('Y-m-d');
                $lista = $porDia[$k] ?? collect();
                $abiertas = $lista->whereIn('estado', \App\Models\Orden::ABIERTOS);
                $hayAtraso = $abiertas->contains(fn ($o) => $o->atrasada);
            @endphp
            <a href="{{ route('calendario.index', ['mes' => $mes->format('Y-m'), 'dia' => $k]) }}"
               class="{{ $d->month !== $mes->month ? 'fuera' : '' }} {{ $d->isToday() ? 'hoy' : '' }} {{ $d->isSameDay($dia) ? 'sel' : '' }} {{ in_array($d->dayOfWeek, $cerrados) ? 'cerrado' : '' }}"
               aria-label="{{ $d->translatedFormat('j \d\e F') }}: {{ $lista->count() }} entregas">
                <span>{{ $d->day }}</span>
                <span class="dots">
                    @if ($abiertas->count())<span class="dot {{ $hayAtraso ? 'late' : '' }}">{{ $abiertas->count() }}</span>@endif
                    @if ($lista->count() > $abiertas->count())<span class="dot" style="background:#b9ab9b">✓{{ $lista->count() - $abiertas->count() }}</span>@endif
                </span>
            </a>
        @endfor
    </div>
    <p class="muted" style="font-size:.75rem;margin:8px 0 0">
        <span class="dot" style="display:inline-grid;min-width:16px;height:16px;border-radius:8px;background:var(--brand-2);color:#fff;font-size:.65rem;place-items:center">n</span> por entregar ·
        <span style="display:inline-grid;min-width:16px;height:16px;border-radius:8px;background:var(--bad);color:#fff;font-size:.65rem;place-items:center">n</span> atrasados ·
        <span style="display:inline-grid;min-width:16px;height:16px;border-radius:8px;background:#b9ab9b;color:#fff;font-size:.65rem;place-items:center">✓</span> entregados
    </p>
</section>

<section class="card">
    <h2>{{ ucfirst($F::fechaLarga($dia)) }} <small class="muted">{{ $delDia->count() }} entrega(s)</small></h2>
    @if (in_array($dia->dayOfWeek, $cerrados))<div class="alert warn">Este día el negocio está cerrado.</div>@endif
    @if ($delDia->isEmpty())
        <div class="empty">Sin entregas programadas.</div>
    @else
        <ul class="list">
            @foreach ($delDia as $orden)
                @include('partials.orden-item', ['orden' => $orden])
            @endforeach
        </ul>
    @endif
</section>

<section class="card">
    <h2>📲 Ver las entregas en el calendario del celular</h2>
    <p class="muted" style="font-size:.88rem;margin-top:0">Suscriba su Google Calendar a este enlace y todas las entregas aparecerán solas (Google lo actualiza cada pocas horas). En un computador: Google Calendar → <i>Otros calendarios</i> → <b>＋</b> → <i>Desde URL</i> → pegue el enlace.</p>
    <input readonly value="{{ $feedUrl }}" onclick="this.select()">
    <div class="btns" style="margin-top:8px">
        <button type="button" class="btn sec" data-copiar="{{ $feedUrl }}">🔗 Copiar enlace</button>
        <a class="btn ghost" href="https://calendar.google.com/calendar/r?cid={{ rawurlencode(str_replace(['https://', 'http://'], 'webcal://', $feedUrl)) }}" target="_blank" rel="noopener">Abrir en Google Calendar</a>
    </div>
</section>
@endsection
