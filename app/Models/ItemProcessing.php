<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemProcessing extends Model
{
    use HasFactory;

    public function setData(object|array $payload): self
    {

        $this->process_id = $payload->process_id;
        $this->item_id = $payload->item['id'];
        $this->stock_id = $payload->raw_stock['id'];
        $this->unit_id = $payload->unit['id'];
        $this->processed_quantity = $payload->processed_quantity;
        $this->wastage_quantity = $payload->wastage_quantity;
        $this->average_price = $payload->pe_price['total_amount'] / $payload->pe_price['quantity'];
        $this->created_user_id = auth()->user()->id;

        return $this;
    }
}
