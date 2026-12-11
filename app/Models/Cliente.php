<?php

namespace App\Models;

use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'telefono', 'documento', 'direccion', 'ciudad', 'notas'];

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class)->latest('fecha_recibido');
    }

    public function getPrimerNombreAttribute(): string
    {
        return ucfirst(mb_strtolower(strtok(trim($this->nombre), ' ') ?: $this->nombre));
    }

    public function getTelefonoWhatsappAttribute(): ?string
    {
        return WhatsApp::normalizar($this->telefono);
    }
}
