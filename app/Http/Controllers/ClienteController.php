<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Orden;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $clientes = Cliente::withCount('ordenes')
            ->when($q !== '', fn ($x) => $x->where('nombre', 'like', "%{$q}%")->orWhere('telefono', 'like', "%{$q}%")->orWhere('documento', 'like', "%{$q}%"))
            ->orderBy('nombre')->paginate(30)->withQueryString();

        return view('clientes.index', compact('clientes', 'q'));
    }

    public function show(Cliente $cliente)
    {
        $ordenes = $cliente->ordenes()->with('items')->withSum('abonos', 'valor')->get();
        $saldo = $ordenes->whereIn('estado', Orden::ABIERTOS)->sum(fn ($o) => $o->saldo);

        return view('clientes.show', compact('cliente', 'ordenes', 'saldo'));
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'telefono' => ['required', 'string', 'max:30'],
            'documento' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:190'],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]));

        return redirect()->route('clientes.show', $cliente)->with('ok', 'Cliente actualizado.');
    }

    /** Autocompletar en el formulario de trabajo (JSON). */
    public function buscar(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Cliente::where('telefono', 'like', "%{$q}%")->orWhere('nombre', 'like', "%{$q}%")
                ->orderBy('nombre')->limit(8)
                ->get(['id', 'nombre', 'telefono', 'documento', 'direccion', 'ciudad'])
        );
    }
}
