@php($F = \App\Support\Formato::class)
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#7a4a22">
    <title>Remisión N° {{ $orden->numero }} · {{ $negocio['nombre'] }}</title>
    <meta property="og:title" content="Remisión N° {{ $orden->numero }} · {{ $negocio['nombre'] }}">
    <meta property="og:description" content="Entrega: {{ $F::fechaLarga($orden->entrega) }}, {{ $F::hora($orden->entrega) }} · Saldo {{ $F::pesos($orden->saldo) }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <style>
        :root{--ink:#1f2a44;--blue:#2d4f8b;--line:#9fb3d6;--red:#c0392b;--paper:#fff}
        *{box-sizing:border-box}
        body{margin:0;background:#efe7dc;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);padding:12px}
        .hoja{max-width:640px;margin:0 auto;background:var(--paper);border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.12);padding:18px;position:relative;overflow:hidden}
        .hoja:before{content:"";position:absolute;left:0;top:0;right:0;height:6px;background:var(--blue)}
        .enc{display:flex;gap:12px;align-items:flex-start;border-bottom:2px solid var(--blue);padding-bottom:10px}
        .enc .logo{font-size:38px;line-height:1}
        .enc h1{margin:0;font-size:1.3rem;color:var(--blue)}
        .enc p{margin:2px 0;font-size:.8rem}
        .no{margin-left:auto;text-align:right;min-width:110px}
        .no small{display:block;font-size:.7rem;color:var(--blue);font-weight:700}
        .no b{font-size:1.6rem;color:var(--red);font-variant-numeric:tabular-nums}
        .datos{display:grid;grid-template-columns:1fr auto;gap:0;border:1px solid var(--line);border-radius:6px;margin:12px 0;font-size:.9rem}
        .datos div{padding:6px 8px;border-bottom:1px solid var(--line)}
        .datos div:nth-last-child(-n+2){border-bottom:0}
        .datos div:nth-child(odd){border-right:1px solid var(--line)}
        .datos small{display:block;font-size:.65rem;color:var(--blue);font-weight:700;text-transform:uppercase}
        table{width:100%;border-collapse:collapse;font-size:.92rem;border:1px solid var(--line)}
        th{background:var(--blue);color:#fff;font-size:.7rem;text-transform:uppercase;padding:6px;text-align:left}
        td{padding:7px 6px;border-bottom:1px solid #d9e2f1;vertical-align:top}
        .r{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
        .tot{margin-left:auto;width:min(100%,260px);margin-top:10px;font-variant-numeric:tabular-nums}
        .tot div{display:flex;justify-content:space-between;padding:4px 8px}
        .tot .t{background:var(--blue);color:#fff;font-weight:700;border-radius:6px;font-size:1.05rem}
        .tot .s{color:var(--red);font-weight:700;font-size:1.1rem}
        .entrega{margin:14px 0;border:2px dashed var(--blue);border-radius:10px;padding:12px;text-align:center}
        .entrega b{display:block;font-size:1.15rem;margin:4px 0}
        .btns{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:10px}
        .btn{display:inline-flex;align-items:center;gap:6px;padding:11px 14px;border-radius:10px;text-decoration:none;font-weight:600;font-size:.92rem;background:var(--blue);color:#fff;border:0;cursor:pointer;font-family:inherit}
        .btn.sec{background:#e4ebf7;color:var(--blue)}
        .btn.wa{background:#1fa855}
        .cond{font-size:.75rem;border:1px solid var(--line);border-radius:6px;padding:8px;margin-top:12px}
        .pie{font-size:.72rem;text-align:center;color:#5b6a86;margin-top:12px}
        .estado{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.75rem;font-weight:700;background:#e4ebf7;color:var(--blue)}
        @media print{
            body{background:#fff;padding:0}.hoja{box-shadow:none;border-radius:0;max-width:none}
            .no-print{display:none!important}
            .entrega{break-inside:avoid}
        }
    </style>
</head>
<body>
<div class="hoja">
    <div class="enc">
        <div class="logo">👞</div>
        <div>
            <h1>{{ $negocio['nombre'] }}</h1>
            @if ($negocio['eslogan'])<p><i>{{ $negocio['eslogan'] }}</i></p>@endif
            @foreach (preg_split('/\r?\n/', (string) $negocio['propietarios']) as $p)
                @if (trim($p))<p>{{ $p }}</p>@endif
            @endforeach
            <p>📍 {{ $negocio['direccion'] }}, {{ $negocio['ciudad'] }} · 📞 {{ $negocio['telefono'] }}</p>
            <p>🕖 {{ $negocio['horario'] }}</p>
        </div>
        <div class="no">
            <small>REMISIÓN No.</small>
            <b>{{ $orden->numero }}</b>
        </div>
    </div>

    <div class="datos">
        <div><small>Cliente</small>{{ $orden->cliente->nombre }}</div>
        <div><small>Fecha</small>{{ $orden->fecha_recibido->format('d-m-Y') }}</div>
        <div><small>Teléfono</small>{{ $orden->cliente->telefono }}</div>
        <div><small>NIT / C.C.</small>{{ $orden->cliente->documento ?: '—' }}</div>
        @if ($orden->cliente->direccion)
            <div><small>Dirección</small>{{ $orden->cliente->direccion }}</div>
            <div><small>Ciudad</small>{{ $orden->cliente->ciudad ?: '—' }}</div>
        @endif
    </div>

    <table>
        <thead><tr><th style="width:50px">Cant.</th><th>Descripción</th><th class="r">Valor</th></tr></thead>
        <tbody>
        @foreach ($orden->items as $item)
            <tr><td>{{ $item->cantidad }}</td><td>{{ $item->descripcion }}</td><td class="r">{{ $F::pesos($item->valor) }}</td></tr>
        @endforeach
        @if ($orden->notas)
            <tr><td></td><td colspan="2" style="font-size:.82rem;color:#5b6a86;white-space:pre-line">{{ $orden->notas }}</td></tr>
        @endif
        </tbody>
    </table>

    <div class="tot">
        <div class="t"><span>TOTAL</span><span>{{ $F::pesos($orden->total) }}</span></div>
        @foreach ($orden->abonos as $a)
            <div><span>Abono {{ $a->fecha->format('d/m') }} ({{ $a->metodo_nombre }})</span><span>{{ $F::pesos($a->valor) }}</span></div>
        @endforeach
        <div class="s"><span>SALDO</span><span>{{ $F::pesos($orden->saldo) }}</span></div>
    </div>

    <div class="entrega">
        @if ($orden->estado === 'entregado')
            <span class="estado">✓ Trabajo entregado {{ $orden->entregado_at?->format('d/m/Y') }}</span>
        @elseif ($orden->estado === 'cancelado')
            <span class="estado">Trabajo cancelado</span>
        @else
            @if ($orden->estado === 'listo')<span class="estado">✓ ¡Su trabajo ya está listo!</span>@endif
            <div>📅 Fecha de entrega</div>
            <b>{{ ucfirst($F::fechaLarga($orden->entrega, true)) }} · {{ $F::hora($orden->entrega) }}</b>
            <div style="font-size:.85rem">📍 {{ $negocio['direccion'] }}, {{ $negocio['ciudad'] }}</div>
            <div class="btns no-print">
                <a class="btn" href="{{ $google }}" target="_blank" rel="noopener">📅 Agregar a Google Calendar</a>
                <a class="btn sec" href="{{ route('publico.ics', $orden->token) }}">⬇ Otro calendario (.ics)</a>
            </div>
        @endif
    </div>

    @if ($negocio['condiciones'])
        <div class="cond"><b>CONDICIONES:</b> {{ $negocio['condiciones'] }}</div>
    @endif

    <div class="btns no-print" style="margin-top:14px">
        <button class="btn sec" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
        <a class="btn wa" href="https://wa.me/{{ \App\Support\WhatsApp::normalizar($negocio['telefono']) }}?text={{ rawurlencode('Hola, consulto por mi remisión N° '.$orden->numero) }}" target="_blank" rel="noopener">💬 Escribir a la zapatería</a>
    </div>

    <div class="pie">{{ $negocio['servicios'] }}</div>
</div>
@if (request('imprimir'))
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
</body>
</html>
