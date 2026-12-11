<?php

namespace App\Http\Controllers;

use App\Models\Abono;
use App\Models\Cliente;
use App\Models\Orden;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $hoy = today();
        $inicioMes = $hoy->copy()->startOfMonth();

        $abiertas = Orden::abiertas()->with('cliente')->withSum('abonos', 'valor')->get();

        $kpi = [
            'pendientes' => $abiertas->whereIn('estado', ['recibido', 'en_proceso'])->count(),
            'listos' => $abiertas->where('estado', 'listo')->count(),
            'hoy' => $abiertas->filter(fn ($o) => $o->fecha_entrega->isSameDay($hoy))->count(),
            'atrasados' => $abiertas->filter(fn ($o) => $o->fecha_entrega->lt($hoy))->count(),
            'por_cobrar' => $abiertas->sum(fn ($o) => $o->saldo),
            'cobrado_hoy' => (int) Abono::whereDate('fecha', $hoy)->sum('valor'),
            'cobrado_mes' => (int) Abono::where('fecha', '>=', $inicioMes)->sum('valor'),
            'trabajos_mes' => Orden::where('fecha_recibido', '>=', $inicioMes)->where('estado', '!=', 'cancelado')->count(),
            'vendido_mes' => (int) Orden::where('fecha_recibido', '>=', $inicioMes)->where('estado', '!=', 'cancelado')->sum('total'),
            'clientes' => Cliente::count(),
        ];

        // Ingresos (abonos) de los últimos 14 días
        $desde = $hoy->copy()->subDays(13);
        $porDia = Abono::where('fecha', '>=', $desde)->get()
            ->groupBy(fn ($a) => $a->fecha->format('Y-m-d'))
            ->map(fn ($g) => (int) $g->sum('valor'));
        $ingresos = collect(range(0, 13))->map(function ($i) use ($desde, $porDia) {
            $d = $desde->copy()->addDays($i);

            return ['fecha' => $d, 'valor' => $porDia[$d->format('Y-m-d')] ?? 0];
        });

        $porMetodo = Abono::where('fecha', '>=', $inicioMes)
            ->selectRaw('metodo, SUM(valor) as total')->groupBy('metodo')->orderByDesc('total')->pluck('total', 'metodo');

        $proximas = $abiertas->sortBy(fn ($o) => $o->entrega->timestamp)->take(8);
        $atrasadas = $abiertas->filter(fn ($o) => $o->fecha_entrega->lt($hoy))->sortBy('fecha_entrega');

        return view('dashboard', compact('kpi', 'ingresos', 'porMetodo', 'proximas', 'atrasadas'));
    }
}
