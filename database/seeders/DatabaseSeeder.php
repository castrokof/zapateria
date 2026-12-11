<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Crea los usuarios de los propietarios.
     * La contraseña inicial se toma de ADMIN_PASSWORD en .env (por defecto "zapateria2026").
     * Cámbiela al primer ingreso desde Ajustes.
     */
    public function run(): void
    {
        $clave = env('ADMIN_PASSWORD', 'zapateria2026');

        User::updateOrCreate(['usuario' => 'carlos'], [
            'name' => 'Carlos Julio Castro Gutiérrez',
            'rol' => 'admin',
            'password' => $clave,
        ]);

        User::updateOrCreate(['usuario' => 'maria'], [
            'name' => 'María Leira Galeano Alvarado',
            'rol' => 'admin',
            'password' => $clave,
        ]);
    }
}
