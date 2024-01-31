<?php
namespace App\Services;

use App\Actions\AccountsActions;
use Illuminate\Support\Str;

class Ledger
{
    protected static array $creditableAccounts = [
        'Suppliers',
        'Commissioners',
        'Consignees',
        'ShareHolders',
        'Employees'
    ];

    protected static array $debitAbleAccounts = [
        'Customers'
    ];
    protected $statement = null;
    public function __construct(
        protected string $transactionType,
        protected int $credit_account,
        protected int $debit_account,
        protected int $credit_currency,
        protected int $debit_currency,
        protected float $amount,
        protected float $exchange_rate,
        protected float $exchange_amount,
        protected string|null $remarks = null
    ) {
        $this->statement = new AccountsActions::$modelNameResolver[Str::of($this->transactionType)->singular()->append('Ledger')->toString]();
    }

    protected function is_exchange(): bool
    {
        return !($this->credit_currency == $this->debit_currency);
    }

    public function create_statement(): self
    {

        return $this;
    }

    public function update_balance()
    {

    }
}