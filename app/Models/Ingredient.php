<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ingredient extends Model
{
    use BelongsToShop;

    protected $fillable = [
        'shop_id',
        'supplier_id',
        'name',
        'sku',
        'unit',
        'quantity',
        'min_quantity',
        'cost_per_unit',
        'category',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'min_quantity' => 'float',
            'cost_per_unit' => 'float',
            'active' => 'boolean',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getStockStatusAttribute(): string
    {
        if ($this->quantity <= 0) {
            return 'rupture';
        }

        if ($this->quantity <= $this->min_quantity) {
            return 'faible';
        }

        return 'ok';
    }

    public function getTotalValueAttribute(): float
    {
        return round($this->quantity * $this->cost_per_unit, 2);
    }
}
