<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class)->select([
            'stock_id',
            'id',
            'item_id',
            'price',
            'quantity',
            'total_amount'
        ]);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(ItemUnitMeasurement::class, 'item_id')->with('unit');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(ItemIngredient::class, 'product_id')->with([
            'item' => function ($query) {
                $query->with(['inventory', 'units']);
            },
            'unit',
        ]);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ItemExpense::class, 'product_id')->with(['currency', 'expense']);
    }
}
