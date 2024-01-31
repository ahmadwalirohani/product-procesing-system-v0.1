<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasFactory;

    public function details(): HasMany
    {
        return $this->hasMany(PurchaseDetails::class, 'purchase_id')->with('item')->with('unit');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class)->select([
            'id',
            'name',
            'symbol'
        ]);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->select([
            'id',
            'name',
            'code'
        ]);
    }

    public function container_details(): HasMany
    {
        return $this->hasMany(PurchaseContainerDetials::class, 'purchase_id');
    }
}