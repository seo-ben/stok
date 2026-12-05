<?php

namespace App\Models\Concerns;

use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToShop
{
    public static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $builder): void {
            $user = Auth::user();
            if ($user && $user->shop_id) {
                $builder->where($builder->getModel()->getTable() . '.shop_id', $user->shop_id);
            }
        });

        static::creating(function (Model $model): void {
            if (empty($model->shop_id)) {
                $user = Auth::user();
                if ($user && $user->shop_id) {
                    $model->shop_id = $user->shop_id;
                }
            }
        });
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
