<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\Orden;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Genera eventos de calendario (iCalendar .ics y enlaces de Google Calendar)
 * para la entrega de cada trabajo.
 */
class Calendario
{
    public const DURACION_MIN = 30;

    public static function titulo(Orden $orden, bool $paraNegocio = false): string
    {
        $n = Ajuste::todos();

        return $paraNegocio
            ? "Entrega #{$orden->numero} · {$orden->cliente->nombre}"
            : "Recoger trabajo en {$n['nombre']} (Remisión {$orden->numero})";
    }

    public static function descripcion(Orden $orden, bool $paraNegocio = false): string
    {
        $orden->loadMissing('cliente', 'items', 'abonos');
        $n = Ajuste::todos();
        $txt = "Remisión N° {$orden->numero}\n{$orden->resumen}\n"
            .'Total: '.Formato::pesos($orden->total).' · Saldo: '.Formato::pesos($orden->saldo)."\n";
        $txt .= $paraNegocio
            ? "Cliente: {$orden->cliente->nombre} · Tel: {$orden->cliente->telefono}\n".route('ordenes.show', $orden)
            : "Remisión: ".route('publico.remision', $orden->token)."\nTel: {$n['telefono']}\nHorario: {$n['horario']}";

        return $txt;
    }

    public static function ubicacion(): string
    {
        $n = Ajuste::todos();

        return "{$n['nombre']}, {$n['direccion']}, {$n['ciudad']}";
    }

    public static function googleLink(Orden $orden, bool $paraNegocio = false): string
    {
        $ini = $orden->entrega->copy()->utc();
        $fin = $ini->copy()->addMinutes(self::DURACION_MIN);

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => static::titulo($orden, $paraNegocio),
            'dates' => $ini->format('Ymd\THis\Z').'/'.$fin->format('Ymd\THis\Z'),
            'details' => static::descripcion($orden, $paraNegocio),
            'location' => static::ubicacion(),
            'ctz' => config('app.timezone'),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Un .ics con uno o varios eventos. */
    public static function ics(Collection $ordenes, bool $paraNegocio = false, ?string $nombreCal = null): string
    {
        $n = Ajuste::todos();
        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Zapateria//Control de trabajos//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.static::escapar($nombreCal ?? $n['nombre']),
            'X-WR-TIMEZONE:'.config('app.timezone'),
        ];

        foreach ($ordenes as $orden) {
            $ini = $orden->entrega->copy()->utc();
            $fin = $ini->copy()->addMinutes(self::DURACION_MIN);
            $lineas = array_merge($lineas, [
                'BEGIN:VEVENT',
                'UID:orden-'.$orden->id.'-'.substr($orden->token, 0, 8).'@'.parse_url(config('app.url'), PHP_URL_HOST),
                'DTSTAMP:'.Carbon::now()->utc()->format('Ymd\THis\Z'),
                'DTSTART:'.$ini->format('Ymd\THis\Z'),
                'DTEND:'.$fin->format('Ymd\THis\Z'),
                'SUMMARY:'.static::escapar(static::titulo($orden, $paraNegocio)),
                'DESCRIPTION:'.static::escapar(static::descripcion($orden, $paraNegocio)),
                'LOCATION:'.static::escapar(static::ubicacion()),
                'STATUS:'.($orden->estado === 'cancelado' ? 'CANCELLED' : 'CONFIRMED'),
                'BEGIN:VALARM',
                'TRIGGER:-PT2H',
                'ACTION:DISPLAY',
                'DESCRIPTION:'.static::escapar(static::titulo($orden, $paraNegocio)),
                'END:VALARM',
                'END:VEVENT',
            ]);
        }

        $lineas[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([static::class, 'plegar'], $lineas))."\r\n";
    }

    private static function escapar(string $t): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], $t);
    }

    /** RFC 5545: líneas de máximo 75 octetos. */
    private static function plegar(string $linea): string
    {
        if (strlen($linea) <= 75) {
            return $linea;
        }
        $out = '';
        $actual = '';
        foreach (mb_str_split($linea) as $ch) {
            if (strlen($actual.$ch) > ($out === '' ? 75 : 74)) {
                $out .= ($out === '' ? '' : "\r\n ").$actual;
                $actual = '';
            }
            $actual .= $ch;
        }

        return $out."\r\n ".$actual;
    }
}
