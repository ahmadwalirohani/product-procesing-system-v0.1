<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrders extends Model
{
    use HasFactory;

    public function setData(object|array $payload): self
    {
        $this->supplier_id = $payload->supplier;
        $this->item_id = $payload->item;
        $this->stock_id = $payload->stock;
        $this->unit_id = $payload->unit;
        $this->bill_no = $payload->bill_no;
        $this->remarks = $payload->remarks;
        $this->order_quantity = $payload->quantity;
        $this->price = $payload->price;
        $this->created_user_id = auth()->user()->id;

        return $this;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->select([
            'id',
            'name',
            'code'
        ]);
    }
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id')->with('units');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }
}
