<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenItem extends Model
{
    protected $table = 'orden_items';
    protected $fillable = ['cantidad', 'descripcion', 'precio', 'valor'];

    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class);
    }
}
