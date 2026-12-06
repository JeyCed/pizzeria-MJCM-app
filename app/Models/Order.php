<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'source', 'customer_name', 'customer_phone', 'payment_method', 'status', 'total',
        'started_at', 'finished_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'source' => OrderSource::class,
            'payment_method' => PaymentMethod::class,
            'total' => 'decimal:2',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** ¿Llegó desde la página pública? */
    public function isWeb(): bool
    {
        return $this->source === OrderSource::Web;
    }

    /** Órdenes que todavía no se entregan. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', OrderStatus::activeValues());
    }

    /** "#0042" */
    protected function number(): Attribute
    {
        return Attribute::get(fn () => '#'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT));
    }

    /** Nombre del cliente, o un texto neutro si no se capturó. */
    protected function customerLabel(): Attribute
    {
        return Attribute::get(fn () => $this->customer_name ?: 'Sin nombre');
    }

    protected function totalLabel(): Attribute
    {
        return Attribute::get(fn () => Money::format($this->total));
    }

    /** Número total de piezas (suma de cantidades). */
    protected function pieces(): Attribute
    {
        return Attribute::get(fn () => (int) $this->items->sum('quantity'));
    }
}
