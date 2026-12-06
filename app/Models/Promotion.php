<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    protected $fillable = ['title', 'description', 'tag', 'product_size_id', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }

    /** Promociones visibles en la página pública. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('active', true)->orderBy('sort_order')->orderBy('id');
    }
}
