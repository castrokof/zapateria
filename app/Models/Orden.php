<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Orden extends Model
{
    use HasFactory;

    protected $table = 'ordenes';

    public const ESTADOS = [
        'recibido' => 'Recibido',
        'en_proceso' => 'En proceso',
        'listo' => 'Listo para entregar',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];

    /** Estados en los que el trabajo sigue en el taller. */
    public const ABIERTOS = ['recibido', 'en_proceso', 'listo'];

    protected $fillable = [
        'numero', 'cliente_id', 'user_id', 'fecha_recibido', 'fecha_entrega',
        'hora_entrega', 'estado', 'total', 'notas', 'entregado_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_recibido' => 'date',
            'fecha_entrega' => 'date',
            'entregado_at' => 'datetime',
            'total' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Orden $orden) {
            $orden->token ??= Str::random(32);
            $orden->numero ??= static::siguienteNumero();
        });
    }

    public static function siguienteNumero(): int
    {
        $max = (int) static::max('numero');
        $inicial = (int) Ajuste::get('consecutivo_inicial', 1);

        return max($max + 1, $inicial);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrdenItem::class);
    }

    public function abonos(): HasMany
    {
        return $this->hasMany(Abono::class)->orderBy('fecha');
    }

    public function scopeAbiertas(Builder $q): Builder
    {
        return $q->whereIn('estado', self::ABIERTOS);
    }

    public function getAbonadoAttribute(): int
    {
        return (int) ($this->abonos_sum_valor ?? $this->abonos->sum('valor'));
    }

    public function getSaldoAttribute(): int
    {
        return max(0, $this->total - $this->abonado);
    }

    public function getEstadoNombreAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function getAtrasadaAttribute(): bool
    {
        return in_array($this->estado, self::ABIERTOS) && $this->fecha_entrega->lt(today());
    }

    /** Fecha y hora de entrega como Carbon (zona del negocio). */
    public function getEntregaAttribute(): Carbon
    {
        $hora = $this->hora_entrega ?: Ajuste::get('hora_entrega', '16:00');

        return Carbon::parse($this->fecha_entrega->format('Y-m-d').' '.$hora, config('app.timezone'));
    }

    public function getResumenAttribute(): string
    {
        return $this->items->map(fn ($i) => trim($i->cantidad.' '.$i->descripcion))->implode(', ');
    }

    public function recalcularTotal(): void
    {
        $this->total = (int) $this->items()->sum('valor');
        $this->save();
    }
}
