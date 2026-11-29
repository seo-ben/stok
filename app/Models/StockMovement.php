<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPES = [
        'in' => 'Entrée',
        'out' => 'Sortie',
        'adjustment' => 'Ajustement',
        'waste' => 'Perte / Casse',
        'return' => 'Retour',
    ];

    protected $fillable = [
        'ingredient_id',
        'user_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'unit_cost',
        'reason',
        'reference',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'quantity_before' => 'float',
            'quantity_after' => 'float',
            'unit_cost' => 'float',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
