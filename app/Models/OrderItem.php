<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'product_id', 'product_size_id',
        'product_name', 'size_name', 'unit_price', 'quantity', 'notes', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    protected function unitPriceLabel(): Attribute
    {
        return Attribute::get(fn () => Money::format($this->unit_price));
    }

    protected function subtotalLabel(): Attribute
    {
        return Attribute::get(fn () => Money::format($this->subtotal));
    }
}
