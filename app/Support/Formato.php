<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Formato
{
    public static function pesos($valor): string
    {
        return '$'.number_format((int) $valor, 0, ',', '.');
    }

    /** "miércoles 9 de diciembre" */
    public static function fechaLarga(CarbonInterface $f, bool $conAnio = false): string
    {
        return $f->translatedFormat($conAnio ? 'l j \d\e F \d\e Y' : 'l j \d\e F');
    }

    /** "4:00 p. m." */
    public static function hora(CarbonInterface $f): string
    {
        return $f->format('g:i').($f->format('A') === 'AM' ? ' a. m.' : ' p. m.');
    }

    /** Convierte "65.000", "$65,000" o "65000" a entero. */
    public static function aEntero($valor): int
    {
        return (int) preg_replace('/\D/', '', (string) $valor);
    }
}
