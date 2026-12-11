<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ajuste extends Model
{
    protected $table = 'ajustes';
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['clave', 'valor'];

    /** Todos los ajustes (defaults del config + lo guardado en BD). */
    public static function todos(): array
    {
        if (! app()->bound('ajustes.memo')) {
            $guardados = static::query()->pluck('valor', 'clave')->all();
            app()->instance('ajustes.memo', array_merge(
                config('zapateria'),
                array_filter($guardados, fn ($v) => $v !== null && $v !== '')
            ));
        }

        return app('ajustes.memo');
    }

    public static function get(string $clave, $default = null)
    {
        return static::todos()[$clave] ?? $default;
    }

    public static function set(string $clave, $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        app()->forgetInstance('ajustes.memo');
    }

    public static function feedToken(): string
    {
        $token = static::get('feed_token');
        if (! $token) {
            $token = Str::random(32);
            static::set('feed_token', $token);
        }

        return $token;
    }
}
