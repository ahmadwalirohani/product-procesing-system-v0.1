<?php
namespace App\Traits;

use App\Models\Currency;
use App\Models\Inventory;
use Illuminate\Support\Facades\DB;

trait HasInventory
{
    /**
     * Create a new inventory record.
     *
     * @param int $stock_id The ID of the stock.
     * @param int $item_id The ID of the item.
     * @return void
     */
    protected static function create_inventory(
        int $stock_id,
        int $item_id,
        float|null $quantity = 0,
        float $price = 0,
        float|null $per_quantity = 0,
        string|null $batch_no = null,
        object|array $extra = []

    ): object {
        $inventory = new Inventory();
        $inventory->stock_id = $stock_id;
        $inventory->item_id = $item_id;
        $inventory->quantity = $quantity;
        $inventory->price = $price;
        $inventory->per_quantity = $per_quantity;
        $inventory->total_amount = $price * $quantity;
        $inventory->batch_no = $batch_no;
        foreach ($extra as $column) {
            $inventory[$column->key] = $column->value;
        }
        $inventory->save();

        return $inventory;
    }

    /**
     * Update the item inventory.
     *
     * @param int    $stock_id      The ID of the stock.
     * @param int    $item_id       The ID of the item.
     * @param float  $quantity      The quantity to update.
     * @param bool   $is_deduction  Optional. Whether the item is a deducted or added. Default is false.
     *
     * @return void
     */
    protected static function update_item_inventory(
        int $stock_id,
        int $item_id,
        float $quantity,
        float $total_amount = 0,
        float $price = 0,
        bool $is_deduction = false,
        object|array $extra = [],
        string|bool $batch_no = false
    ): object {
        $inventory = Inventory::find(
            Inventory::where([
                'item_id' => $item_id,
                'stock_id' => $stock_id
            ])
                ->when($batch_no && strlen($batch_no) > 0, function ($query) use ($batch_no) {
                    $query->whereBatchNo($batch_no);
                })->first()->id
        );

        if ($quantity > 0) {
            $inventory->total_amount = (
                $is_deduction
                ? ($total_amount == 0 ? $inventory->total_amount - (floatval(number_format(($inventory->total_amount / $inventory->quantity), 3)) * $quantity) : $inventory->total_amount - $total_amount)
                : $inventory->total_amount + $total_amount
            );
            $inventory->quantity = (
                $is_deduction
                ? $inventory->quantity - $quantity
                : $inventory->quantity + $quantity
            );

            if ($inventory->quantity && !$is_deduction)
                $inventory->price = $inventory->total_amount / $inventory->quantity;
        }
        foreach ($extra as $column) {
            if (!is_bool($column) && $column->key == 'pending_quantity')
                $inventory[$column->key] = $extra->is_deduction ? ($inventory[$column->key] - $column->value) : ($inventory[$column->key] + $column->value);
            else if (!is_bool($column))
                $inventory[$column->key] = $column->value;
        }
        $inventory->save();

        return $inventory;
    }

    protected static function check_availability(
        int $stock_id,
        int $item_id,
        float $quantity,
        bool $for_deduction = false,
        string|bool $batch_no = false
    ): bool {
        $inventory = Inventory::where([
            'stock_id' => $stock_id,
            'item_id' => $item_id,
        ])
            ->when($batch_no && strlen($batch_no) > 0, function ($query) use ($batch_no) {
                $query->whereBatchNo($batch_no);
            })
            ->first();

        return $for_deduction
            ? ($inventory->quantity - $quantity) < 0
            : false;
    }

    protected static function is_in_stock_exist(
        int $stock_id,
        int $item_id,
        string|bool $batch_no = false
    ): bool {
        $inventory = Inventory::where([
            'item_id' => $item_id,
            'stock_id' => $stock_id
        ])
            ->when($batch_no && strlen($batch_no) > 0, function ($query) use ($batch_no) {
                $query->whereBatchNo($batch_no);
            });

        return $inventory->first()
            ? true
            : false;
    }

    protected static function exchange_amount_to_currency(
        int $currency_id,
        float $amount
    ): float {
        $exchanged = $amount;
        $defaultCurrency = Currency::where('is_default', 1)->first()->id;
        if ($currency_id !== $defaultCurrency) {
            $result = DB::table('exchange_rates as c1')
                ->select('c1.currency_id', 'c1.rate', 'c1.amount', 'c1.id')
                ->whereRaw('c1.id = (
                        SELECT MAX(c2.id)
                        FROM exchange_rates c2
                        WHERE c1.currency_id = c2.currency_id
            )')
                ->orderBy('c1.currency_id')
                ->get();
            foreach ($result as $rate) {
                if ($rate->currency_id == $currency_id)
                    $exchanged = (($rate->rate / $rate->amount) / (1 / 1)) * (float) $amount;
            }
        }
        return $exchanged;
    }
}
