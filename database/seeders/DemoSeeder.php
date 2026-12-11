<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Orden;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos ficticios para probar la app: php artisan db:seed --class=DemoSeeder
 * (no lo ejecute en producción).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $u = User::first();

        $trabajos = [
            ['Ana Gómez', '3001112233', [[3, 'Pares zapatos pegar y coser', 65000]], 30000, -4, 2, 'recibido'],
            ['Luis Pérez', '3104445566', [[1, 'Media suela botas', 45000], [1, 'Tapas tacón', 15000]], 60000, -3, 0, 'listo'],
            ['Marta Ruiz', '3157778899', [[1, 'Cambio cremallera bolso', 35000]], 10000, -6, -1, 'en_proceso'],
            ['Jorge Díaz', '3209990011', [[2, 'Pares tenis costura lateral', 40000]], 20000, -1, 3, 'recibido'],
            ['Sofía Mora', '3012223344', [[1, 'Zapato formal a medida', 280000]], 140000, -10, 8, 'en_proceso'],
            ['Pedro Lara', '3165556677', [[1, 'Teñido botines', 30000]], 30000, -8, -2, 'entregado'],
        ];

        foreach ($trabajos as [$nombre, $tel, $items, $abono, $recibido, $entrega, $estado]) {
            $c = Cliente::firstOrCreate(['telefono' => $tel], ['nombre' => $nombre, 'ciudad' => 'Cali']);
            $o = Orden::create([
                'cliente_id' => $c->id, 'user_id' => $u->id,
                'fecha_recibido' => today()->addDays($recibido),
                'fecha_entrega' => today()->addDays($entrega),
                'estado' => $estado,
                'entregado_at' => $estado === 'entregado' ? now()->addDays($entrega) : null,
            ]);
            foreach ($items as [$cant, $desc, $valor]) {
                $o->items()->create(['cantidad' => $cant, 'descripcion' => $desc, 'precio' => intdiv($valor, $cant), 'valor' => $valor]);
            }
            $o->recalcularTotal();
            $o->abonos()->create(['valor' => $abono, 'metodo' => 'efectivo', 'fecha' => now()->addDays($recibido), 'nota' => 'Abono inicial', 'user_id' => $u->id]);
            if ($estado === 'entregado' && $o->total > $abono) {
                $o->abonos()->create(['valor' => $o->total - $abono, 'metodo' => 'nequi', 'fecha' => now()->addDays($entrega), 'user_id' => $u->id]);
            }
        }
    }
}
