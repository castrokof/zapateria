<?php

namespace App\Http\Controllers;

use App\Models\Abono;
use App\Models\Orden;
use App\Support\Formato;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AbonoController extends Controller
{
    public function store(Request $request, Orden $orden)
    {
        $request->merge(['valor' => Formato::aEntero($request->input('valor'))]);
        $orden->load('abonos');

        $datos = $request->validate([
            'valor' => ['required', 'integer', 'min:1', 'max:'.max(1, $orden->saldo)],
            'metodo' => ['required', Rule::in(array_keys(Abono::METODOS))],
            'nota' => ['nullable', 'string', 'max:190'],
        ], [
            'valor.max' => 'El abono no puede ser mayor al saldo ('.Formato::pesos($orden->saldo).').',
        ]);

        $orden->abonos()->create($datos + ['fecha' => now(), 'user_id' => $request->user()->id]);

        return redirect()->route('ordenes.show', [$orden, 'whatsapp' => 'pago'])
            ->with('ok', 'Abono de '.Formato::pesos($datos['valor']).' registrado.');
    }

    public function destroy(Orden $orden, Abono $abono)
    {
        abort_unless($abono->orden_id === $orden->id, 404);
        $abono->delete();

        return redirect()->route('ordenes.show', $orden)->with('ok', 'Abono eliminado.');
    }
}
