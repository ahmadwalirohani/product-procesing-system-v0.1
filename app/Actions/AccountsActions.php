<?php
namespace App\Actions;

use App\Events\OnUserAction;
use App\Http\Requests\CreateAccountRequest;
use App\Traits\HasBalance;
use App\Traits\HasLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class AccountsActions
{
    use HasBalance, HasLedger;
    public static array $modelNameResolver = [
        "Supplier" => \App\Models\Supplier::class,
        "SupplierLedger" => \App\Models\SupplierLedger::class,
        "SupplierAccount" => \App\Models\SupplierAccount::class,
        "Customer" => \App\Models\Customer::class,
        "CustomerLedger" => \App\Models\CustomerLedger::class,
        "CustomerAccount" => \App\Models\CustomerAccount::class,
        "Commissioner" => \App\Models\Commissioner::class,
        "CommissionerLedger" => \App\Models\CommissionerLedger::class,
        "CommissionerAccount" => \App\Models\CommissionerAccount::class,
        "ConsigneeLedger" => \App\Models\ConsigneeLedger::class,
        "Consignee" => \App\Models\Consignee::class,
        "ConsigneeAccount" => \App\Models\ConsigneeAccount::class,
        "Employee" => \App\Models\Employee::class,
        "EmployeeLedger" => \App\Models\EmployeeLedger::class,
        "EmployeeAccount" => \App\Models\EmployeeAccount::class,
        "ShareHolder" => \App\Models\ShareHolder::class,
        "ShareHolderLedger" => \App\Models\ShareHolderLedger::class,
        "ShareHolderAccount" => \App\Models\ShareHolderAccount::class,
        'BankAccount' => \App\Models\BankAccount::class,
        'TillAccount' => \App\Models\TillAccount::class,
    ];
    public static function create_new_account(CreateAccountRequest $createAccountRequest)
    {

        DB::beginTransaction();
        $account = $createAccountRequest->is_update == 'true' ? self::$modelNameResolver[$createAccountRequest->type]::find($createAccountRequest->id) : new self::$modelNameResolver[$createAccountRequest->type]();
        if ($createAccountRequest->hasFile('image')) {
            $extension = $createAccountRequest->file('image')[0]->getClientOriginalExtension();
            $imageName = 'image' . time() . '.' . $extension;
            $imageNameToStore = '/storage/images/' . $imageName;
            $createAccountRequest->file("image")[0]->move("storage/images", $imageName);
            $account->image = $imageNameToStore;
        }
        $account->name = $createAccountRequest->name;
        $account->code = $createAccountRequest->code;
        $account->job = $createAccountRequest->job;
        $account->address = $createAccountRequest->address;
        $account->phone = $createAccountRequest->phone;
        $account->email = $createAccountRequest->email;
        $account->created_user_id = auth()->id();
        $account->save();

        if ($createAccountRequest->is_update == 'false')
            $account_id = DB::table(self::$modelNameResolver[$createAccountRequest->type]::$table_name)->max('id');
        if ($createAccountRequest->is_update == 'false')
            foreach ($createAccountRequest->Balancies as $balance) {
                self::create_account_balance(
                    new self::$modelNameResolver[$createAccountRequest->type . 'Account'](),
                    $balance['id'],
                    $account_id,
                    $balance['amount'],
                    Str::of(self::$modelNameResolver[$createAccountRequest->type]::$table_name)->singular()->append('_id')
                );
                if ($balance['status']) {
                    self::create_new_statement(
                        new self::$modelNameResolver[$createAccountRequest->type . 'Ledger'](),
                        $account_id,
                        Str::of(self::$modelNameResolver[$createAccountRequest->type]::$table_name)->singular()->append('_id'),
                        $balance['id'],
                        null,
                        'START-AMOUNT',
                        $balance['amount'],
                        $balance['amount'],
                        0
                    );
                }
            }
        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            $createAccountRequest->type . '-ACCOUNT-' . ($createAccountRequest->is_update == 'true' ? 'UPDATED' : 'CREATED'),
            $createAccountRequest->name . '   ---   #' . $createAccountRequest->code
        );
        return 'success';
    }
}
