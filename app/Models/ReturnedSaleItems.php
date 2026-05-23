<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnedSaleItems extends Model
{
    use HasFactory;


    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function sale_details(): BelongsTo
    {
        return $this->belongsTo(SaleDetails::class, 'sale_details_id')->with([
            'sale' => function ($query) {
                $query->with(['customer', 'currency']);
            }
        ]);
    }



    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->select([
            'id',
            'name',
            'code'
        ]);
    }
}
