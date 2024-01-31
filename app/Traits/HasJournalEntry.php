<?php
namespace App\Traits;

use App\Models\JournalEntry;

trait HasJournalEntry
{
    /**
     * Create a new journal entry.
     *
     * @param string $transactionType The type of transaction.
     * @param string $credit_type The credit type.
     * @param string $debit_type The debit type.
     * @param float $credit_type_amount The amount for the credit type.
     * @param float $debit_type_amount The amount for the debit type.
     * @param float $credit_type_balance The balance for the credit type.
     * @param float $debit_type_balance The balance for the debit type.
     * @param int $credit_type_currency The currency for the credit type.
     * @param int $debit_type_currency The currency for the debit type.
     * @param float $exchange_rate The exchange rate.
     * @param float $exchange_amount The exchange amount.
     * @param int|null $credit_type_id The ID of the credit type.
     * @param int|null $debit_type_id The ID of the debit type.
     * @param string|null $remarks Optional remarks for the journal entry. Default is null.
     *
     * @return void
     */
    protected static function create_new_journalentry(
        string $transactionType,
        string|null $credit_type,
        string|null $debit_type,
        float $credit_type_amount,
        float $debit_type_amount,
        float $credit_type_balance,
        float $debit_type_balance,
        int $credit_type_currency,
        int $debit_type_currency,
        float $exchange_rate,
        float $exchange_amount,
        int|null $credit_type_id = null,
        int|null $debit_type_id = null,
        string|null $remarks = null,
        object|null $extraColumns = null
    ): void {

        $entry = new JournalEntry();
        $entry->transactionType = $transactionType;
        $entry->credit_type = $credit_type;
        $entry->debit_type = $debit_type;
        $entry->credit_type_amount = $credit_type_amount;
        $entry->debit_type_amount = $debit_type_amount;
        $entry->credit_type_balance = $credit_type_balance;
        $entry->debit_type_balance = $debit_type_balance;
        $entry->credit_type_currency_id = $credit_type_currency;
        $entry->debit_type_currency_id = $debit_type_currency;
        $entry->exchange_rate = $exchange_rate;
        $entry->exchange_amount = $exchange_amount;
        $entry->remarks = $remarks;
        if ($credit_type_id && $credit_type)
            $entry[(strtolower($credit_type) == 'expense' ? 'code' : strtolower($credit_type)) . "_id"] = $credit_type_id;
        if ($debit_type_id && $debit_type)
            $entry[(strtolower($debit_type) == 'income' ? 'code' : strtolower($debit_type)) . "_id"] = $debit_type_id;
        $entry->created_user_id = auth()->id();

        foreach ($extraColumns as $column => $value) {
            $entry[$column] = $value;
        }
        $entry->save();
    }

    protected static function resolve_transaction_type(
        string $credit,
        string $debit
    ): array|bool {
        $accounts = [
            'Tills',
            'Banks'
        ];
        $types = [];
        if (in_array($credit, $accounts)) {
            $types[count($types)] = 'credit';
        }
        if (in_array($debit, $accounts)) {
            $types[count($types)] = 'debit';
        }
        if (empty($types)) {
            return false;
        }
        return (array) $types;
    }
}