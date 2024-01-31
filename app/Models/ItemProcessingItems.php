<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ItemProcessingItems extends Model
{
    use HasFactory;

    public function setData(object|array $payload, int $pid): self
    {

        $this->item_processing_id = $pid;
        $this->item_id = $payload->item['id'];
        $this->unit_id = $payload->unit['id'];
        $this->price = $payload->price;
        $this->quantity = $payload->quantity;

        return $this;
    }
}
