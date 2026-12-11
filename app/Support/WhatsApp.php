<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\Orden;

/**
 * Arma los mensajes y los enlaces wa.me (no requiere API de pago:
 * abre WhatsApp en el celular con el mensaje listo para enviar).
 */
class WhatsApp
{
    /** Deja el número en formato internacional sin "+" (Colombia por defecto). */
    public static function normalizar(?string $telefono): ?string
    {
        $num = preg_replace('/\D/', '', (string) $telefono);
        if ($num === '') {
            return null;
        }
        if (strlen($num) === 10 && str_starts_with($num, '3')) {
            $num = '57'.$num; // celular colombiano
        }
        if (strlen($num) === 7) {
            $num = '572'.$num; // fijo Cali (602)
        }

        return $num;
    }

    public static function link(?string $telefono, string $mensaje): string
    {
        $num = static::normalizar($telefono);

        return 'https://wa.me/'.($num ?? '').'?text='.rawurlencode($mensaje);
    }

    public static function tipos(): array
    {
        return [
            'remision' => 'Remisión + invitación de entrega',
            'recordatorio' => 'Recordatorio de entrega',
            'listo' => 'Trabajo listo para recoger',
            'pago' => 'Comprobante de pago',
            'gracias' => 'Gracias por recoger',
        ];
    }

    public static function mensaje(Orden $orden, string $tipo = 'remision'): string
    {
        $orden->loadMissing('cliente', 'items', 'abonos');
        $n = Ajuste::todos();
        $nombre = $orden->cliente->primer_nombre;
        $entrega = $orden->entrega;
        $cuando = Formato::fechaLarga($entrega, true).' a las '.Formato::hora($entrega);
        $urlRemision = route('publico.remision', $orden->token);
        $urlGoogle = route('publico.google', $orden->token);
        $urlIcs = route('publico.ics', $orden->token);
        $saldo = Formato::pesos($orden->saldo);
        $firma = "\n*{$n['nombre']}*\n📍 {$n['direccion']}, {$n['ciudad']}\n📞 {$n['telefono']}\n🕖 {$n['horario']}";

        return match ($tipo) {
            'recordatorio' => "Hola {$nombre} 👋\nLe recordamos que su trabajo (remisión N° {$orden->numero}) está programado para entrega el *{$cuando}*.\n"
                .($orden->saldo > 0 ? "Saldo pendiente: *{$saldo}*\n" : "Su trabajo está totalmente pagado ✅\n")
                ."\n🧾 Remisión: {$urlRemision}\n📅 Agregar a su calendario: {$urlGoogle}\n".$firma,

            'listo' => "Hola {$nombre} 👋\n¡Buenas noticias! Su trabajo (remisión N° {$orden->numero}) *ya está listo* para recoger 👞✨\n"
                ."Resumen: {$orden->resumen}\n"
                .($orden->saldo > 0 ? "Saldo a pagar al recoger: *{$saldo}*\n" : "Su trabajo está totalmente pagado ✅\n")
                ."\n🧾 Remisión: {$urlRemision}\n".$firma,

            'pago' => "Hola {$nombre} 👋\nRegistramos su pago para la remisión N° {$orden->numero}.\n"
                ."Total: ".Formato::pesos($orden->total)."\nAbonado: ".Formato::pesos($orden->abonado)."\n*Saldo: {$saldo}*\n"
                ."\n🧾 Remisión actualizada: {$urlRemision}\n".$firma,

            'gracias' => "Hola {$nombre} 👋\nGracias por confiar en nosotros. Su trabajo (remisión N° {$orden->numero}) fue entregado.\n"
                ."Si algo no queda a su gusto, escríbanos. ¡Lo esperamos pronto! 🙌\n".$firma,

            default => static::remision($orden, $nombre, $cuando, $urlRemision, $urlGoogle, $urlIcs, $firma),
        };
    }

    private static function remision(Orden $orden, string $nombre, string $cuando, string $urlRemision, string $urlGoogle, string $urlIcs, string $firma): string
    {
        $lineas = $orden->items->map(fn ($i) => "• {$i->cantidad} {$i->descripcion} — ".Formato::pesos($i->valor))->implode("\n");

        return "Hola {$nombre} 👋\nRecibimos su trabajo. Este es su comprobante:\n\n"
            ."🧾 *Remisión N° {$orden->numero}* — ".$orden->fecha_recibido->format('d/m/Y')."\n"
            .$lineas."\n\n"
            ."Total: ".Formato::pesos($orden->total)."\n"
            ."Abono: ".Formato::pesos($orden->abonado)."\n"
            ."*Saldo: ".Formato::pesos($orden->saldo)."*\n\n"
            ."📅 *Invitación de entrega:* {$cuando}\n"
            ."Agregar a Google Calendar: {$urlGoogle}\n"
            ."Agregar a otro calendario (.ics): {$urlIcs}\n\n"
            ."Ver / descargar remisión: {$urlRemision}\n"
            .$firma;
    }
}
