<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickInventory extends Model
{
    use HasFactory;

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function pick(): BelongsTo
    {
        return $this->belongsTo(ItemPick::class, 'pick_id');
    }

    public function purchase_container(): BelongsTo
    {
        return $this->belongsTo(PurchaseContainer::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }
}