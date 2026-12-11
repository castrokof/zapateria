<?php

namespace App\Http\Controllers;

use App\Models\Orden;
use App\Support\Calendario;

/** Páginas que ve el cliente desde el enlace de WhatsApp (sin login). */
class PublicoController extends Controller
{
    public function remision(string $token)
    {
        $orden = Orden::where('token', $token)->with('cliente', 'items', 'abonos')->firstOrFail();

        return view('publico.remision', [
            'orden' => $orden,
            'google' => Calendario::googleLink($orden),
        ]);
    }

    /** Enlace corto para WhatsApp que redirige a Google Calendar. */
    public function google(string $token)
    {
        $orden = Orden::where('token', $token)->with('cliente', 'items', 'abonos')->firstOrFail();

        return redirect()->away(Calendario::googleLink($orden));
    }

    public function ics(string $token)
    {
        $orden = Orden::where('token', $token)->with('cliente', 'items', 'abonos')->firstOrFail();

        return response(Calendario::ics(collect([$orden])), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="entrega-remision-'.$orden->numero.'.ics"',
        ]);
    }
}
