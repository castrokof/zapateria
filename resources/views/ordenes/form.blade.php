@extends('layouts.app')
@php $editando = $orden->exists; @endphp
@section('title', $editando ? 'Editar remisión #'.$numero : 'Nuevo trabajo')
@section('back', $editando ? route('ordenes.show', $orden) : route('ordenes.index'))

@section('content')
@php
    $items = old('items', $editando
        ? $orden->items->map(fn ($i) => ['cantidad' => $i->cantidad, 'descripcion' => $i->descripcion, 'precio' => $i->valor])->all()
        : [['cantidad' => 1, 'descripcion' => '', 'precio' => '']]);
    $c = $cliente;
    $cerrados = array_map('intval', array_filter(explode(',', (string) $negocio['dias_cerrado']), 'strlen'));
@endphp

<form method="POST" action="{{ $editando ? route('ordenes.update', $orden) : route('ordenes.store') }}" id="form-orden" autocomplete="off">
    @csrf
    @if ($editando) @method('PUT') @endif

    <section class="card">
        <h2>Remisión N° <span class="num">{{ $numero }}</span></h2>
        <div class="f2">
            <div>
                <label for="fecha_recibido">Fecha recibido</label>
                <input type="date" id="fecha_recibido" name="fecha_recibido" value="{{ old('fecha_recibido', $orden->fecha_recibido?->format('Y-m-d')) }}" required>
            </div>
            <div></div>
        </div>
    </section>

    <section class="card">
        <h2>Cliente</h2>
        <input type="hidden" name="cliente_id" id="cliente_id" value="{{ old('cliente_id', $c?->id) }}">
        <div class="ac">
            <label for="telefono">Teléfono / WhatsApp *</label>
            <input type="tel" id="telefono" name="telefono" inputmode="tel" value="{{ old('telefono', $c?->telefono) }}" placeholder="312 000 0000" required data-buscar="{{ route('clientes.buscar') }}">
            <div class="ac-list" id="ac-list"></div>
        </div>
        <label for="nombre">Nombre *</label>
        <input id="nombre" name="nombre" value="{{ old('nombre', $c?->nombre) }}" autocapitalize="words" required>
        <details {{ old('documento', $c?->documento) || old('direccion', $c?->direccion) ? 'open' : '' }}>
            <summary class="muted" style="margin-top:10px;cursor:pointer">Más datos (cédula/NIT, dirección)</summary>
            <label for="documento">Cédula / NIT</label>
            <input id="documento" name="documento" inputmode="numeric" value="{{ old('documento', $c?->documento) }}">
            <label for="direccion">Dirección</label>
            <input id="direccion" name="direccion" value="{{ old('direccion', $c?->direccion) }}">
            <label for="ciudad">Ciudad</label>
            <input id="ciudad" name="ciudad" value="{{ old('ciudad', $c?->ciudad ?? $negocio['ciudad']) }}">
        </details>
    </section>

    <section class="card">
        <h2>Trabajos</h2>
        <div class="f3 f3-head muted" style="font-size:.75rem;font-weight:600"><span>CANT.</span><span>DESCRIPCIÓN</span><span>VALOR</span><span></span></div>
        <div id="items">
            @foreach ($items as $i => $it)
                <div class="f3 item" style="margin-top:6px">
                    <input type="number" name="items[{{ $i }}][cantidad]" value="{{ $it['cantidad'] ?? 1 }}" min="1" inputmode="numeric" required>
                    <input name="items[{{ $i }}][descripcion]" value="{{ $it['descripcion'] ?? '' }}" placeholder="Descripción (ej: pares zapatos pegar y coser)" class="desc">
                    <input name="items[{{ $i }}][precio]" value="{{ ($it['precio'] ?? '') !== '' ? number_format(\App\Support\Formato::aEntero($it['precio']), 0, ',', '.') : '' }}" inputmode="numeric" placeholder="Valor $" class="dinero valor">
                    <button type="button" class="btn sm ghost quitar" aria-label="Quitar">✕</button>
                </div>
            @endforeach
        </div>
        <template id="tpl-item">
            <div class="f3 item" style="margin-top:6px">
                <input type="number" name="items[__][cantidad]" value="1" min="1" inputmode="numeric" required>
                <input name="items[__][descripcion]" placeholder="Descripción del trabajo" class="desc">
                <input name="items[__][precio]" inputmode="numeric" placeholder="Valor $" class="dinero valor">
                <button type="button" class="btn sm ghost quitar" aria-label="Quitar">✕</button>
            </div>
        </template>
        <button type="button" class="btn sm sec" id="agregar" style="margin-top:8px">＋ Agregar otro trabajo</button>

        <p class="muted" style="font-size:.8rem;margin:12px 0 4px">Servicios frecuentes (toque para agregar):</p>
        <div class="chips" style="flex-wrap:wrap">
            @foreach (['Pegar y coser', 'Media suela', 'Suela completa', 'Tapas', 'Costura', 'Cambio de cremallera', 'Teñido', 'Limpieza', 'Horma / ensanchar', 'Reparación bolso', 'Calzado a medida'] as $s)
                <button type="button" class="chip servicio">{{ $s }}</button>
            @endforeach
        </div>

        <div class="totales" style="margin-top:12px;border-top:1px solid var(--line);padding-top:10px">
            <span class="big">TOTAL</span><span class="big" id="total">$0</span>
        </div>
    </section>

    @unless ($editando)
    <section class="card">
        <h2>Abono</h2>
        <div class="f2">
            <div>
                <label for="abono">Valor abono (AB)</label>
                <input id="abono" name="abono" class="dinero" inputmode="numeric" value="{{ old('abono') }}" placeholder="$0">
            </div>
            <div>
                <label for="metodo">Medio de pago</label>
                <select id="metodo" name="metodo">
                    @foreach (\App\Models\Abono::METODOS as $k => $t)
                        <option value="{{ $k }}" @selected(old('metodo') === $k)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="chips" style="margin-top:8px">
            <button type="button" class="chip" data-abono="0">Sin abono</button>
            <button type="button" class="chip" data-abono="50">50%</button>
            <button type="button" class="chip" data-abono="100">Pago total</button>
        </div>
        <div class="totales" style="margin-top:6px">
            <span>Saldo</span><b id="saldo" style="color:var(--bad)">$0</b>
        </div>
    </section>
    @endunless

    <section class="card">
        <h2>Entrega</h2>
        <div class="f2">
            <div>
                <label for="fecha_entrega">Fecha de entrega *</label>
                <input type="date" id="fecha_entrega" name="fecha_entrega" value="{{ old('fecha_entrega', $orden->fecha_entrega?->format('Y-m-d')) }}" required data-cerrados="{{ implode(',', $cerrados) }}">
            </div>
            <div>
                <label for="hora_entrega">Hora</label>
                <input type="time" id="hora_entrega" name="hora_entrega" value="{{ old('hora_entrega', $orden->hora_entrega ? substr($orden->hora_entrega, 0, 5) : $negocio['hora_entrega']) }}">
            </div>
        </div>
        <div class="chips" style="margin-top:8px">
            @foreach ([1 => 'Mañana', 2 => '2 días', 3 => '3 días', 5 => '5 días', 7 => '1 semana', 15 => '15 días'] as $d => $t)
                <button type="button" class="chip" data-dias="{{ $d }}">{{ $t }}</button>
            @endforeach
        </div>
        <div id="aviso-fecha" class="alert warn hide" style="margin-top:8px"></div>
        <p class="muted" id="fecha-texto" style="margin:6px 0 0"></p>

        <label for="notas">Observaciones</label>
        <textarea id="notas" name="notas" placeholder="Color, marca, estado en que llega, detalles especiales…">{{ old('notas', $orden->notas) }}</textarea>
    </section>

    <button class="btn block" style="font-size:1.05rem">{{ $editando ? 'Guardar cambios' : '✓ Guardar y generar remisión' }}</button>
</form>
@endsection
