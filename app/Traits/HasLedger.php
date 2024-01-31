<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasLedger
{
    protected static function create_new_statement(
        Model $model,
        int $model_id,
        string $model_id_name,
        int $currency_id,
        int|null $ex_currency_id,
        string $transactionType,
        float $balance,
        float $credit,
        float $debit,
        string $remarks = null,
        bool $is_exchange = false,
        int|null $bill_no = null,
        object|null $offsetType = null,
        object|array $extraColumns = []
    ) {
        $statment = new $model();
        $statment[$model_id_name] = $model_id;
        $statment->currency_id = $currency_id;
        $statment->ex_currency_id = $ex_currency_id;
        $statment->transactionType = $transactionType;
        $statment->balance = $balance;
        $statment->credit = $credit;
        $statment->debit = $debit;
        $statment->remarks = $remarks;
        $statment->is_exchange = $is_exchange;
        $statment->created_user_id = auth()->id();
        if ($bill_no)
            $statment->bill_no = $bill_no;
        if ($offsetType)
            $statment[$offsetType->key] = $offsetType->value;

        foreach ($extraColumns as $column => $value) {
            $statment[$column] = $value;
        }

        $statment->save();
    }

    protected static function resolve_account_type_of_personals(
        string $credit_type,
        string $debit_type,
    ): string|bool {
        $types = [
            'Suppliers',
            'Commissioners',
            'Consignees',
            'Employees',
            'ShareHolders',
            'Customers'
        ];

        if (in_array($credit_type, $types)) {
            return 'credit';
        } else if (in_array($debit_type, $types)) {
            return 'debit';
        } else {
            return false;
        }
    }

    protected static function check_account_balance_ability(
        string $type,
        string $account
    ): bool {
        $creditAbles = [
            'Suppliers',
            'Commissioners',
            'Employees',
            'ShareHolders'
        ];
        $debitAbles = [
            'Consignees',
            'Customers'
        ];
        if (in_array($account, $creditAbles) && $type == 'credit') {
            return true;
        }
        return in_array($account, $debitAbles) && $type == 'debit'
            ? true
            : false;
    }

}
