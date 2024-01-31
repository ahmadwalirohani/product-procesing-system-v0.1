<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemPick extends Model
{
    use HasFactory;

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->select([
            'id',
            'name',
            'unit',
            'code'
        ]);
    }

    public function composition_items(): HasMany
    {
        return $this->hasMany(PickComposingItem::class, 'pick_id')->with(['item', 'stock']);
    }
}
