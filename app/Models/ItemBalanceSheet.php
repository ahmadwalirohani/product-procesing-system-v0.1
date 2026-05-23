<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemBalanceSheet extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'currency_id',
        'pu_amount',
        'pu_quantity',
        'pu_r_quantity',
        'pu_r_amount',
        's_amount',
        's_quantity',
        's_r_quantity',
        's_r_amount',
        'profit_amount',
        'wa_amount',
        'wa_quantity',
        'pr_amount',
        'pr_quantity',
        'pr_i_amount',
        'pr_i_quantity',
        'pr_e_amount',
        'prd_i_amount',
        'prd_i_quantity',
        'prd_e_amount',
        'prd_in_amount',
        'prd_in_quantity',
        'date',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class)->select(['id', 'name', 'unit_id'])->with('unit');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class)->select(['id', 'symbol']);
    }

    public function updateRecord($item, object $payload): self
    {

        if (isset($payload->pu_amount))
            $item->pu_amount += (float) $payload?->pu_amount;
        if (isset($payload->pu_quantity))
            $item->pu_quantity += (float) $payload?->pu_quantity;
        if (isset($payload->pu_r_quantity))
            $item->pu_r_quantity += (float) $payload?->pu_r_quantity;
        if (isset($payload->pu_r_amount))
            $item->pu_r_amount += (float) $payload?->pu_r_amount;
        if (isset($payload->s_quantity))
            $item->s_quantity += (float) $payload?->s_quantity;
        if (isset($payload->s_amount))
            $item->s_amount += (float) $payload?->s_amount;
        if (isset($payload->profit_amount))
            $item->profit_amount += (float) $payload->profit_amount;
        if (isset($payload->s_r_quantity))
            $item->s_r_quantity += (float) $payload->s_r_quantity;
        if (isset($payload->s_r_amount))
            $item->s_r_amount += (float) $payload->s_r_amount;
        if (isset($payload->wa_amount))
            $item->wa_amount += (float) $payload->wa_amount;
        if (isset($payload->wa_quantity))
            $item->wa_quantity += (float) $payload->wa_quantity;
        if (isset($payload->pr_amount))
            $item->pr_amount += (float) $payload->pr_amount;
        if (isset($payload->pr_quantity))
            $item->pr_quantity += (float) $payload->pr_quantity;
        if (isset($payload->pr_i_amount))
            $item->pr_i_amount += (float) $payload->pr_i_amount;
        if (isset($payload->pr_i_quantity))
            $item->pr_i_quantity += (float) $payload->pr_i_quantity;
        if (isset($payload->pr_e_amount))
            $item->pr_e_amount += (float) $payload->pr_e_amount;
        if (isset($payload->prd_i_amount))
            $item->prd_i_amount += (float) $payload->prd_i_amount;
        if (isset($payload->prd_i_quantity))
            $item->prd_i_quantity += (float) $payload->prd_i_quantity;
        if (isset($payload->prd_e_amount))
            $item->prd_e_amount += (float) $payload->prd_e_amount;
        if (isset($payload->prd_in_amount))
            $item->prd_in_amount += (float) $payload->prd_in_amount;
        if (isset($payload->prd_in_quantity))
            $item->prd_in_quantity += (float) $payload->prd_in_quantity;

        return $this;
    }
}
