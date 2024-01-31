<?php
namespace App\Actions;

use App\Events\OnUserAction;
use App\Http\Requests\CreateBankRequest;
use App\Http\Requests\CreateJournalEntryRequest;
use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\Purchase;
use App\Models\SystemInfo;
use App\Models\Till;
use App\Models\TillAccount;
use App\Reports\FinancialReports;
use App\Traits\HasBalance;
use App\Traits\HasJournalEntry;
use App\Traits\HasLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinancialActions
{
    use HasBalance, HasJournalEntry, HasLedger;

    public static function store_bank(CreateBankRequest $createBankRequest)
    {
        DB::beginTransaction();

        $bank = $createBankRequest->is_update ? Bank::find($createBankRequest->id) : new Bank();
        $bank->name = $createBankRequest->name;
        $bank->owner_name = $createBankRequest->owner_name;
        $bank->phone = $createBankRequest->phone;
        $bank->email = $createBankRequest->email;
        $bank->address = $createBankRequest->address;
        $bank->created_user_id = auth()->id();
        $bank->save();

        if (!$createBankRequest->is_update) {
            $bank_id = DB::table('banks')->max('id');
            foreach ($createBankRequest->Balancies as $balance) {
                self::create_account_balance(
                    new BankAccount(),
                    $balance['id'],
                    $bank_id,
                    $balance['amount'],
                    'bank_id'
                );
                if ($balance['status']) {
                    self::create_new_journalentry(
                        'BANK-START_AMOUNT',
                        'BANK',
                        '',
                        $balance['amount'],
                        0,
                        $balance['amount'],
                        0,
                        $balance['id'],
                        $balance['id'],
                        0,
                        0,
                        $bank_id,
                        null,
                        '',
                        (object) [
                            'currency_id' => $balance['id'],
                            'ex_currency_id' => $balance['id'],
                            'credit' => $balance['amount'],
                            'balance' => $balance['amount'],
                        ]
                    );
                }
            }
        }

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'BANK-ACCOUNT-' . ($createBankRequest->is_update ? 'UPDATED' : 'CREATED'),
            $createBankRequest->name
        );
        return FinancialReports::get_bank_resource();
    }

    public static function store_till(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'Balancies' => 'required|array',
            'type' => 'required'
        ]);
        DB::beginTransaction();

        $till = $request->is_update ? Till::find($request->id) : new Till();
        $till->name = $request->name;
        $till->type = $request->type;
        $till->open_date = now();
        $till->created_user_id = auth()->id();
        $till->save();

        if (!$request->is_update) {
            $till_id = DB::table('tills')->max('id');
            foreach ($request->Balancies as $balance) {
                self::create_account_balance(
                    new TillAccount(),
                    $balance['id'],
                    $till_id,
                    $balance['amount'],
                    'till_id'
                );
                if ($balance['status']) {
                    self::create_new_journalentry(
                        'TILL-START_AMOUNT',
                        'TILL',
                        '',
                        $balance['amount'],
                        0,
                        $balance['amount'],
                        0,
                        $balance['id'],
                        $balance['id'],
                        0,
                        0,
                        $till_id,
                        null,
                        '',
                        (object) [
                            'currency_id' => $balance['id'],
                            'ex_currency_id' => $balance['id'],
                            'credit' => $balance['amount'],
                            'balance' => $balance['amount'],
                        ]
                    );
                }
            }
        }

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'TILL-ACCOUNT-' . ($request->is_update ? 'UPDATED' : 'CREATED'),
            $request->name
        );
        return FinancialReports::get_till_resource();
    }

    public static function create_journal_entry(CreateJournalEntryRequest $request): mixed
    {
        DB::beginTransaction();

        $isPersonalTypeT = self::resolve_account_type_of_personals($request->credit_type['value'], $request->debit_type['value']);

        if ($request->bill_no) {
            $purchase = Purchase::find($request->bill_no);
            $purchase->paid_amount += $request->exchanged_amount;
            $purchase->remaining_amount = $purchase->total_amount - $purchase->paid_amount;
            $purchase->save();
        }


        if ($isPersonalTypeT) {

            $balance = self::update_account_balance(
                new AccountsActions::$modelNameResolver[Str::of($request[Str::of($isPersonalTypeT)->append('_type')->toString()]['value'])->singular()->append('Account')->toString()](),
                $request[Str::of($isPersonalTypeT)->append('_currency')->toString()]['currency_id'],
                $request[Str::of($isPersonalTypeT)->append('_account')->toString()]['id'],
                $isPersonalTypeT == 'credit' ? $request->float('amount') : $request->float('exchanged_amount'),
                Str::of($request[Str::of($isPersonalTypeT)->append('_type')->toString()]['key'])->singular()->lower()->append('_id')->toString(),
                self::check_account_balance_ability(
                    $isPersonalTypeT,
                    Str::of($request[Str::of($isPersonalTypeT)->append('_type')->toString()]['value'])->toString(),
                )
            );
            self::create_new_statement(
                new AccountsActions::$modelNameResolver[Str::of($request[Str::of($isPersonalTypeT)->append('_type')->toString()]['value'])->singular()->append('Ledger')->toString()](),
                $request[Str::of($isPersonalTypeT)->append('_account')->toString()]['id'],
                Str::of($request[Str::of($isPersonalTypeT)->append('_type')->toString()]['key'])->singular()->lower()->append('_id')->toString(),
                $request[Str::of($isPersonalTypeT)->append('_currency')->toString()]['currency_id'],
                $request[Str::of($isPersonalTypeT)->append('_currency')->toString()]['currency_id'],
                Str::of($isPersonalTypeT)->singular()->upper()->append('-')->append(strtoupper($request[Str::of($isPersonalTypeT)->append('_type')->toString()]['value']))->append('-AMOUNT-OF-' . ($isPersonalTypeT == 'credit' ? strtoupper($request->debit_type['value']) : strtoupper($request->credit_type['value'])))->toString(),
                $balance,
                $isPersonalTypeT == 'credit' ? $request->float('amount') : 0,
                $isPersonalTypeT == 'debit' ? $request->float('exchanged_amount') : 0,
                $request->remarks,
                $request->credit_currency['currency_id'] == $request->debit_currency['currency_id'],
                ($request->bill_no ? $purchase->bill_no : null),
                ($request->debit_type['value'] == 'Extra' || $request->credit_type['value'] == '-Extra') ? null :
                (object) [
                    'key' => $isPersonalTypeT == 'credit' ? Str::of($request->debit_type['key'])->singular()->lower()->append('_id')->toString() : Str::of($request->credit_type['key'])->singular()->lower()->append('_id')->toString(),
                    'value' => $isPersonalTypeT == 'credit' ? $request->debit_account['id'] : $request->credit_account['id']
                ],
                (object) [
                    'created_at' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
                ]
            );
        }

        $tillOrBank = self::resolve_transaction_type($request->credit_type['value'], $request->debit_type['value']);
        $sd = [];
        if ($tillOrBank) {
            for ($i = 0; $i < count($tillOrBank); $i++) {
                $balance2 = self::update_account_balance(
                    new AccountsActions::$modelNameResolver[Str::of($request[Str::of($tillOrBank[$i])->append('_type')->toString()]['value'])->singular()->append('Account')->toString()](),
                    $request[$tillOrBank[$i] . '_currency']['currency_id'],
                    $request[Str::of($tillOrBank[$i])->append('_account')->toString()]['id'],
                    $tillOrBank[$i] == 'credit' ? $request->float('exchanged_amount') : $request->float('amount'),
                    Str::of($request[Str::of($tillOrBank[$i])->append('_type')->toString()]['value'])->singular()->lower()->append('_id')->toString(),
                    $tillOrBank[$i] == 'credit' ? false : true
                );

                self::create_new_journalentry(
                    'JOURNAL-PAYMENT-FROM-' . Str::of($request->debit_type['value'])->singular()->upper()->toString() . '-TO-' . Str::of($request->credit_type['value'])->singular()->upper()->toString(),
                    self::isParallelEntry($request->credit_type['value'], $request->debit_type['value']) ? ($tillOrBank[$i] == 'credit' ? Str::of($request->credit_type['key'])->lower()->singular()->toString() : null) : Str::of($request->credit_type['key'])->lower()->singular()->toString(),
                    self::isParallelEntry($request->credit_type['value'], $request->debit_type['value']) ? ($tillOrBank[$i] == 'debit' ? Str::of($request->debit_type['key'])->lower()->singular()->toString() : null) : Str::of($request->debit_type['key'])->lower()->singular()->toString(),
                    $tillOrBank[$i] == 'credit' ? $request->exchanged_amount : 0,
                    $tillOrBank[$i] == 'debit' ? $request->amount : 0,
                    $tillOrBank[$i] == 'credit' ? $balance2 : $balance ?? 0,
                    $tillOrBank[$i] == 'debit' ? $balance2 : $balance ?? 0,
                    $request->credit_currency['currency_id'],
                    $request->debit_currency['currency_id'],
                    $request->exchange_rate,
                    $tillOrBank[$i] == 'debit' ? $request->exchanged_amount : $request->amount,
                    self::isParallelEntry($request->credit_type['value'], $request->debit_type['value']) ? $request[$tillOrBank[$i] . '_account']['id'] : $request->credit_account['id'],
                    //$request->credit_type['value'] == $request->debit_type['value'] ? ($tillOrBank[$i] == 'credit' ? $request[$tillOrBank[$i] . '_account']['id'] : null) : $request->credit_account['id'],
                    self::isParallelEntry($request->credit_type['value'], $request->debit_type['value']) ? $request[$tillOrBank[$i] . '_account']['id'] : $request->debit_account['id'],
                    //$request->credit_type['value'] == $request->debit_type['value'] ? ($tillOrBank[$i] == 'debit' ? $request[$tillOrBank[$i] . '_account']['id'] : null) : $request->debit_account['id'],
                    $request->remarks,
                    (object) [
                        'currency_id' => $request[$tillOrBank[$i] . '_currency']['currency_id'],
                        'ex_currency_id' => $tillOrBank[$i] == 'credit' ? $request->debit_currency['currency_id'] : $request->credit_currency['currency_id'],
                        'credit' => $tillOrBank[$i] == 'credit' ? ($request->credit_currency['currency_id'] == $request->debit_currency['currency_id'] ? $request->amount : $request->exchanged_amount) : 0,
                        'debit' => $tillOrBank[$i] == 'debit' ? ($request->amount) : 0,
                        'balance' => $balance2,
                        'created_at' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
                    ]
                );
            }
        }
        OnUserAction::dispatch(
            auth()->id(),
            'JOURNAL-ENTRY-CREATED',
            "From " . $request->debit_type['value'] . " (" . $request->debit_account["name"] . ") to " . $request->credit_type['value'] . " (" . $request->credit_account["name"] . ") "
        );

        if ($request->is_print) {
            $system_info = SystemInfo::find(1);
            $system_info->payment_no++;
            $system_info->save();
        }

        DB::commit();

        return true;
    }

    protected static function isParallelEntry(string $c_type, string $d_type): bool
    {
        $is_credit_equal = match ($c_type) {
            'Tills' => true,
            'Banks' => true,
            default => false
        };
        $is_debit_equal = match ($d_type) {
            'Tills' => true,
            'Banks' => true,
            default => false
        };

        return (bool) $is_credit_equal === $is_debit_equal;
    }
}
