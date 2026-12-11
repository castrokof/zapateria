<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AjusteController extends Controller
{
    public const CAMPOS = ['nombre', 'eslogan', 'propietarios', 'direccion', 'ciudad', 'telefono', 'horario', 'servicios', 'condiciones', 'hora_entrega', 'consecutivo_inicial'];

    public function edit()
    {
        return view('ajustes.edit', [
            'ajustes' => Ajuste::todos(),
            'usuarios' => User::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'eslogan' => ['nullable', 'string', 'max:190'],
            'propietarios' => ['nullable', 'string', 'max:500'],
            'direccion' => ['required', 'string', 'max:190'],
            'ciudad' => ['required', 'string', 'max:80'],
            'telefono' => ['required', 'string', 'max:40'],
            'horario' => ['nullable', 'string', 'max:190'],
            'servicios' => ['nullable', 'string', 'max:1000'],
            'condiciones' => ['nullable', 'string', 'max:1000'],
            'hora_entrega' => ['required', 'date_format:H:i'],
            'consecutivo_inicial' => ['required', 'integer', 'min:1'],
            'dias_cerrado' => ['nullable', 'array'],
            'dias_cerrado.*' => ['integer', 'between:0,6'],
        ]);

        foreach (self::CAMPOS as $c) {
            Ajuste::set($c, $datos[$c] ?? '');
        }
        Ajuste::set('dias_cerrado', implode(',', $datos['dias_cerrado'] ?? []));

        return back()->with('ok', 'Datos del negocio guardados.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'actual' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], ['actual.current_password' => 'La contraseña actual no es correcta.']);

        $request->user()->update(['password' => Hash::make($request->input('password'))]);

        return back()->with('ok', 'Contraseña actualizada.');
    }

    public function usuario(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'usuario' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique('users', 'usuario')],
            'password' => ['required', 'string', 'min:6'],
        ]);
        $datos['usuario'] = Str::lower($datos['usuario']);
        User::create($datos);

        return back()->with('ok', 'Usuario creado.');
    }

    public function regenerarFeed()
    {
        Ajuste::set('feed_token', Str::random(32));

        return back()->with('ok', 'Se generó un nuevo enlace de calendario. El anterior dejó de funcionar.');
    }
}
