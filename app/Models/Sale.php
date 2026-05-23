<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetails::class)->with(['item', 'unit']);
    }

    public function picks(): HasMany
    {
        return $this->hasMany(SaleDetails::class)->with(['item', 'lot']);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->select([
            'id',
            'name',
            'code'
        ]);
    }

    public function commissioner(): BelongsTo
    {
        return $this->belongsTo(Commissioner::class)->select([
            'id',
            'name',
            'code'
        ]);
    }

    public function consignee(): BelongsTo
    {
        return $this->belongsTo(Consignee::class);
    }
}
