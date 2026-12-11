<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Abono extends Model
{
    public const METODOS = [
        'efectivo' => 'Efectivo',
        'nequi' => 'Nequi',
        'daviplata' => 'Daviplata',
        'transferencia' => 'Transferencia',
        'tarjeta' => 'Tarjeta',
    ];

    protected $fillable = ['valor', 'metodo', 'fecha', 'nota', 'user_id'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'valor' => 'integer'];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getMetodoNombreAttribute(): string
    {
        return self::METODOS[$this->metodo] ?? ucfirst($this->metodo);
    }
}
