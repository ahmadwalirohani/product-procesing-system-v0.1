<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemProduction extends Model
{
    use HasFactory;

    public function product(): BelongsTo
    {
        return $this->belongsTo(Item::class)->with('unit');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(ItemProductionIngredient::class, 'production_id')->with(['item', 'unit']);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ItemProductionExpense::class, 'production_id')->with(['expense', 'currency']);
    }
}