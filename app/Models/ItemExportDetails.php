<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemExportDetails extends Model
{
    use HasFactory;

    public function setData(object|array $payload, int $export_id): self
    {
        $this->item_id = $payload->item['id'];
        $this->quantity = $payload->quantity;
        $this->price = $payload->price;
        $this->stock_id = $payload->stock['id'];
        $this->unit_id = $payload->unit['id'];
        $this->item_export_id = $export_id;

        return $this;
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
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
