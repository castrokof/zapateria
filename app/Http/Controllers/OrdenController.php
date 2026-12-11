<?php

namespace App\Http\Controllers;

use App\Models\Abono;
use App\Models\Cliente;
use App\Models\Orden;
use App\Support\Calendario;
use App\Support\Formato;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrdenController extends Controller
{
    public function index(Request $request)
    {
        $estado = $request->input('estado', 'abiertos');
        $q = trim((string) $request->input('q'));

        $ordenes = Orden::with('cliente', 'items')->withSum('abonos', 'valor')
            ->when($estado === 'abiertos', fn ($x) => $x->abiertas())
            ->when($estado === 'atrasados', fn ($x) => $x->abiertas()->whereDate('fecha_entrega', '<', today()))
            ->when(array_key_exists($estado, Orden::ESTADOS), fn ($x) => $x->where('estado', $estado))
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$q}%")->orWhere('telefono', 'like', "%{$q}%"))
                        ->orWhereHas('items', fn ($i) => $i->where('descripcion', 'like', "%{$q}%"));
                });
            })
            ->orderBy(in_array($estado, ['entregado', 'cancelado', 'todos']) ? 'numero' : 'fecha_entrega', in_array($estado, ['entregado', 'cancelado', 'todos']) ? 'desc' : 'asc')
            ->paginate(25)->withQueryString();

        return view('ordenes.index', compact('ordenes', 'estado', 'q'));
    }

    public function create(Request $request)
    {
        $orden = new Orden([
            'fecha_recibido' => today(),
            'fecha_entrega' => $this->siguienteDiaHabil(today()->addDays(2)),
        ]);
        $cliente = $request->filled('cliente') ? Cliente::find($request->integer('cliente')) : null;

        return view('ordenes.form', [
            'orden' => $orden,
            'cliente' => $cliente,
            'numero' => Orden::siguienteNumero(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request, true);

        $orden = DB::transaction(function () use ($datos, $request) {
            $cliente = $this->guardarCliente($datos);
            $orden = Orden::create([
                'cliente_id' => $cliente->id,
                'user_id' => $request->user()->id,
                'fecha_recibido' => $datos['fecha_recibido'],
                'fecha_entrega' => $datos['fecha_entrega'],
                'hora_entrega' => $datos['hora_entrega'] ?? null,
                'notas' => $datos['notas'] ?? null,
                'estado' => 'recibido',
            ]);
            $this->guardarItems($orden, $datos['items']);

            $abono = Formato::aEntero($datos['abono'] ?? 0);
            if ($abono > 0) {
                $orden->abonos()->create([
                    'valor' => min($abono, $orden->total),
                    'metodo' => $datos['metodo'] ?? 'efectivo',
                    'fecha' => now(),
                    'nota' => 'Abono inicial',
                    'user_id' => $request->user()->id,
                ]);
            }

            return $orden;
        });

        return redirect()->route('ordenes.show', [$orden, 'nuevo' => 1])
            ->with('ok', "Remisión N° {$orden->numero} creada.");
    }

    public function show(Orden $orden)
    {
        $orden->load('cliente', 'items', 'abonos.user', 'user');
        $mensajes = collect(WhatsApp::tipos())->map(fn ($titulo, $tipo) => [
            'titulo' => $titulo,
            'url' => WhatsApp::link($orden->cliente->telefono, WhatsApp::mensaje($orden, $tipo)),
        ]);

        return view('ordenes.show', [
            'orden' => $orden,
            'mensajes' => $mensajes,
            'googleNegocio' => Calendario::googleLink($orden, true),
            'googleCliente' => Calendario::googleLink($orden),
        ]);
    }

    public function edit(Orden $orden)
    {
        $orden->load('cliente', 'items');

        return view('ordenes.form', ['orden' => $orden, 'cliente' => $orden->cliente, 'numero' => $orden->numero]);
    }

    public function update(Request $request, Orden $orden)
    {
        $datos = $this->validar($request, false);

        DB::transaction(function () use ($datos, $orden) {
            $cliente = $this->guardarCliente($datos);
            $orden->update([
                'cliente_id' => $cliente->id,
                'fecha_recibido' => $datos['fecha_recibido'],
                'fecha_entrega' => $datos['fecha_entrega'],
                'hora_entrega' => $datos['hora_entrega'] ?? null,
                'notas' => $datos['notas'] ?? null,
            ]);
            $orden->items()->delete();
            $this->guardarItems($orden, $datos['items']);
        });

        return redirect()->route('ordenes.show', $orden)->with('ok', 'Trabajo actualizado.');
    }

    public function estado(Request $request, Orden $orden)
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(array_keys(Orden::ESTADOS))],
            'cobrar_saldo' => ['nullable', 'boolean'],
            'metodo' => ['nullable', Rule::in(array_keys(Abono::METODOS))],
        ]);

        DB::transaction(function () use ($datos, $orden, $request) {
            $orden->loadMissing('abonos');
            if ($datos['estado'] === 'entregado' && ($datos['cobrar_saldo'] ?? false) && $orden->saldo > 0) {
                $orden->abonos()->create([
                    'valor' => $orden->saldo,
                    'metodo' => $datos['metodo'] ?? 'efectivo',
                    'fecha' => now(),
                    'nota' => 'Pago del saldo al entregar',
                    'user_id' => $request->user()->id,
                ]);
            }
            $orden->estado = $datos['estado'];
            $orden->entregado_at = $datos['estado'] === 'entregado' ? now() : null;
            $orden->save();
        });

        $sugerido = match ($datos['estado']) {
            'listo' => 'listo',
            'entregado' => 'gracias',
            default => null,
        };

        return redirect()->route('ordenes.show', [$orden, 'whatsapp' => $sugerido])
            ->with('ok', 'Estado cambiado a "'.Orden::ESTADOS[$datos['estado']].'".');
    }

    public function destroy(Orden $orden)
    {
        $numero = $orden->numero;
        $orden->delete();

        return redirect()->route('ordenes.index')->with('ok', "Remisión N° {$numero} eliminada.");
    }

    public function imprimir(Orden $orden)
    {
        return redirect()->route('publico.remision', [$orden->token, 'imprimir' => 1]);
    }

    public function ics(Orden $orden)
    {
        $orden->load('cliente', 'items', 'abonos');

        return response(Calendario::ics(collect([$orden]), true), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="entrega-'.$orden->numero.'.ics"',
        ]);
    }

    private function validar(Request $request, bool $nuevo): array
    {
        $request->merge([
            'items' => collect($request->input('items', []))
                ->filter(fn ($i) => trim((string) ($i['descripcion'] ?? '')) !== '')
                ->values()->all(),
        ]);

        return $request->validate([
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['required', 'string', 'max:30'],
            'documento' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:190'],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'fecha_recibido' => ['required', 'date'],
            'fecha_entrega' => ['required', 'date', 'after_or_equal:fecha_recibido'],
            'hora_entrega' => ['nullable', 'date_format:H:i'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.descripcion' => ['required', 'string', 'max:190'],
            'items.*.precio' => ['nullable'],
            'abono' => [$nuevo ? 'nullable' : 'prohibited'],
            'metodo' => ['nullable', Rule::in(array_keys(Abono::METODOS))],
        ], [
            'items.required' => 'Agregue al menos un trabajo a la remisión.',
            'fecha_entrega.after_or_equal' => 'La entrega no puede ser antes de la fecha de recibido.',
        ]);
    }

    private function guardarCliente(array $d): Cliente
    {
        $campos = [
            'nombre' => mb_convert_case(trim($d['nombre']), MB_CASE_TITLE),
            'telefono' => trim($d['telefono']),
            'documento' => $d['documento'] ?? null,
            'direccion' => $d['direccion'] ?? null,
            'ciudad' => $d['ciudad'] ?? null,
        ];

        $cliente = ! empty($d['cliente_id'])
            ? Cliente::find($d['cliente_id'])
            : Cliente::where('telefono', $campos['telefono'])->first();

        if ($cliente) {
            $cliente->update(array_filter($campos, fn ($v) => $v !== null && $v !== ''));

            return $cliente;
        }

        return Cliente::create($campos);
    }

    private function guardarItems(Orden $orden, array $items): void
    {
        foreach ($items as $i) {
            $cantidad = max(1, (int) $i['cantidad']);
            $valor = Formato::aEntero($i['precio'] ?? 0);
            $orden->items()->create([
                'cantidad' => $cantidad,
                'descripcion' => trim($i['descripcion']),
                // "precio" en el formulario es el VALOR total de la línea (como en la libreta)
                'precio' => $cantidad > 0 ? intdiv($valor, $cantidad) : $valor,
                'valor' => $valor,
            ]);
        }
        $orden->recalcularTotal();
    }

    private function siguienteDiaHabil($fecha)
    {
        $cerrados = array_map('intval', array_filter(explode(',', (string) \App\Models\Ajuste::get('dias_cerrado', '')), 'strlen'));
        while (in_array($fecha->dayOfWeek, $cerrados, true)) {
            $fecha->addDay();
        }

        return $fecha;
    }
}
