<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Orden;
use App\Support\Calendario;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CalendarioController extends Controller
{
    public function index(Request $request)
    {
        $mes = $request->filled('mes')
            ? Carbon::createFromFormat('Y-m', $request->input('mes'))->startOfMonth()
            : today()->startOfMonth();

        $inicio = $mes->copy()->startOfWeek(Carbon::MONDAY);
        $fin = $mes->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $ordenes = Orden::with('cliente', 'items')->withSum('abonos', 'valor')
            ->where('estado', '!=', 'cancelado')
            ->whereBetween('fecha_entrega', [$inicio->toDateString(), $fin->toDateString()])
            ->orderBy('fecha_entrega')->orderBy('hora_entrega')->get();

        $porDia = $ordenes->groupBy(fn ($o) => $o->fecha_entrega->format('Y-m-d'));

        $dia = $request->filled('dia') ? Carbon::parse($request->input('dia')) : today();
        $delDia = $porDia[$dia->format('Y-m-d')] ?? collect();
        if (! $dia->between($inicio, $fin)) {
            $delDia = Orden::with('cliente', 'items')->withSum('abonos', 'valor')
                ->where('estado', '!=', 'cancelado')->whereDate('fecha_entrega', $dia)->orderBy('hora_entrega')->get();
        }

        $feedUrl = route('calendario.feed', Ajuste::feedToken());

        return view('calendario.index', compact('mes', 'inicio', 'fin', 'porDia', 'dia', 'delDia', 'feedUrl'));
    }

    /** Feed .ics para suscribirse desde Google Calendar / celular (protegido con token). */
    public function feed(string $token)
    {
        abort_unless(hash_equals(Ajuste::feedToken(), $token), 404);

        $ordenes = Orden::with('cliente', 'items', 'abonos')
            ->where('fecha_entrega', '>=', today()->subDays(60))
            ->orderBy('fecha_entrega')->get();

        return response(Calendario::ics($ordenes, true, Ajuste::get('nombre').' · Entregas'), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="entregas.ics"',
        ]);
    }
}
