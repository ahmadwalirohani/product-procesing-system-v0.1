<?php
namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasBalance
{
    /**
     * Method: create_account_balance
     *
     * Creates a new account balance record.
     *
     * @param Model $model The model instance to associate the balance with.
     * @param int $currency_id The ID of the currency for the balance.
     * @param int $model_id The ID of the model associated with the balance.
     * @param float $amount The amount of the balance.
     * @param string $type The type of the balance (e.g. 'credit', 'debit').
     *
     * @return void
     */
    protected static function create_account_balance(
        Model $model,
        int $currency_id,
        int $model_id,
        float $amount,
        string $type
    ): void {
        $balance = new $model();
        $balance[$type] = $model_id;
        $balance->currency_id = $currency_id;
        $balance->balance = $amount;
        $balance->save();
    }

    /**
     * Update the account balance.
     *
     * @param Model $model The model instance.
     * @param int $currency_id The currency ID.
     * @param int $model_id The model ID.
     * @param float $amount The amount to update the balance by.
     * @param string $type The type of transaction.
     * @param bool $is_credit Whether the transaction is a credit or not. Default is true.
     *
     * @return float The updated account balance.
     */
    protected static function update_account_balance(
        Model $model,
        int $currency_id,
        int $model_id,
        float $amount,
        string $type,
        bool $is_credit = true
    ): float {

        $balance = $model::find(
            $model::where('currency_id', $currency_id)
                ->where($type, $model_id)->first()->id
        );
        $balance->balance = $is_credit
            ? $balance->balance - $amount
            : $balance->balance + $amount;
        $balance->save();

        return (float) $balance->balance;
    }
}