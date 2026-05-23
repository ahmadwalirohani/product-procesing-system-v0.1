<?php
namespace App\Reports;

use App\Actions\AccountsActions;
use App\Http\Resources\GlobalModelResource;
use App\Models\Bank;
use App\Models\Commissioner;
use App\Models\CommissionerLedger;
use App\Models\Consignee;
use App\Models\ConsigneeLedger;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Employee;
use App\Models\EmployeeLedger;
use App\Models\ExpenseIncomeCode;
use App\Models\JournalEntry;
use App\Models\ShareHolder;
use App\Models\ShareHolderLedger;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\Till;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountsReports
{
    protected static array $modelResolver = [
        "Supplier" => Supplier::class,
        'Commissioner' => Commissioner::class,
        'Consignee' => Consignee::class,
        'Employee' => Employee::class,
        'ShareHolder' => ShareHolder::class,
        'Customer' => Customer::class,
        'Expense' => ExpenseIncomeCode::class,
        'Income' => ExpenseIncomeCode::class,
        'Till' => Till::class,
        'Bank' => Bank::class,
    ];
    public static function get_customer_resource(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Customer::with('balancies')->when($payload->query_search != '', function ($query) use ($payload) {
                $query->where('name', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('phone', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('code', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('address', 'LIKE', '%' . $payload->query_search . '%');
            })->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }

    public static function get_supplier_resource(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Supplier::with('balancies')->when($payload->query_search != '', function ($query) use ($payload) {
                $query->where('name', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('phone', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('code', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('address', 'LIKE', '%' . $payload->query_search . '%');
            })->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }

    public static function get_commissioner_resource(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Commissioner::with('balancies')->when($payload->query_search != '', function ($query) use ($payload) {
                $query->where('name', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('phone', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('code', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('address', 'LIKE', '%' . $payload->query_search . '%');
            })->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }

    public static function get_consignee_resource(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Consignee::with('balancies')->when($payload->query_search != '', function ($query) use ($payload) {
                $query->where('name', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('phone', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('code', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('address', 'LIKE', '%' . $payload->query_search . '%');
            })->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }

    public static function get_share_holder_resource(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            ShareHolder::with('balancies')->when($payload->query_search != '', function ($query) use ($payload) {
                $query->where('name', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('phone', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('code', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('address', 'LIKE', '%' . $payload->query_search . '%');
            })->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }

    public static function get_employee_resource(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Employee::with('balancies')->when($payload->query_search != '', function ($query) use ($payload) {
                $query->where('name', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('phone', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('code', 'LIKE', '%' . $payload->query_search . '%')
                    ->whereOr('address', 'LIKE', '%' . $payload->query_search . '%');
            })->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }

    public static function get_customer_as_items(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Customer::with('balancies')->where('status', 1)->selectRaw('id , name , code , phone, false as isActive')->get()
        );
    }

    public static function get_customer_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            CustomerLedger::with('currency')->where([
                'customer_id' => $payload->customer_id->id,
                'currency_id' => $payload->currency
            ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_account_as_items(object $payload): JsonResource
    {
        return new GlobalModelResource(
            AccountsActions::$modelNameResolver[Str::of($payload->_account)->singular()->toString()]::with('balancies')
                ->selectRaw('id,CONCAT(name,"   ",code,"    ",phone) as name,name as sname,phone,address, code ')
                ->get()
        );
    }

    public static function get_account_as_items_for_journal(object $payload): JsonResource
    {
        return new GlobalModelResource(
            self::$modelResolver[Str::of($payload->_account)->singular()->toString()]::when($payload->_account != 'Expenses' && $payload->_account != 'Incomes', function ($query) {
                $query->with('balancies');
            })
                ->when($payload->_account != 'Banks' && $payload->_account != 'Tills', function ($query) {
                    $query->selectRaw('id,CONCAT(name,"   ",code) as name,name as sname');
                })
                ->when($payload->_account == 'Expenses', function ($query) {
                    $query->where('type', 'expense');
                })
                ->when($payload->_account == 'Incomes', function ($query) {
                    $query->where('type', 'income');
                })
                ->where('status', 1)
                ->get()
        );
    }

    public static function get_supplier_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            SupplierLedger::with('currency')->where([
                'supplier_id' => $payload->id->id,
                'currency_id' => $payload->currency
            ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_commissioner_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            CommissionerLedger::with('currency')->where([
                'commissioner_id' => $payload->id->id,
                'currency_id' => $payload->currency
            ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_consignee_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ConsigneeLedger::with('currency')->where([
                'consignee_id' => $payload->id->id,
                'currency_id' => $payload->currency
            ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_employee_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            EmployeeLedger::with('currency')->where([
                'employee_id' => $payload->id->id,
                'currency_id' => $payload->currency
            ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_share_holder_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ShareHolderLedger::with('currency')->where([
                'share_holder_id' => $payload->id->id,
                'currency_id' => $payload->currency
            ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_till_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            JournalEntry::with(['currency', 'ex_currency'])
                ->where([
                    'till_id' => $payload->id->id,
                    'currency_id' => $payload->currency
                ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_bank_ledger_statements(object $payload): JsonResource
    {
        return new GlobalModelResource(
            JournalEntry::with(['currency', 'ex_currency'])
                ->where([
                    'bank_id' => $payload->id->id,
                    'currency_id' => $payload->currency
                ])
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }

    public static function get_on_loan_report(object $payload): JsonResource
    {
        $SupplierAccount = Supplier::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '>', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , code , "خریدار" as type')->get();
        $CustomerAccount = Customer::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '<', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , code , "مشتري" as type')->get();
        $ConsigneeAccount = Consignee::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '<', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , code , "پارټي / کونسایني" as type')->get();
        $EmployeeAccount = Employee::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '>', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , code , "کارمند" as type')->get();
        $ShareHolderAccount = ShareHolder::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '>', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , code , "شریک" as type')->get();
        $CommissionerAccount = Commissioner::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '>', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , code , "کمیشنکار" as type')->get();

        return new GlobalModelResource(
            collect($SupplierAccount)->merge($CommissionerAccount)->merge($ConsigneeAccount)->merge($CustomerAccount)->merge($EmployeeAccount)->merge($ShareHolderAccount)
        );
    }

    public static function get_off_loan_report(object $payload): JsonResource
    {
        $SupplierAccount = Supplier::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '<', 0);
            }
        ])
            ->whereStatus(true)->selectRaw('id, name , phone , address, code , "خریدار" as type')->get();
        $CustomerAccount = Customer::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '>', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , phone , address, code , "مشتري" as type')->get();
        $ConsigneeAccount = Consignee::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '>', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , phone , address, code , "پارټي / کونسایني" as type')->get();
        $EmployeeAccount = Employee::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '<', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , phone , address, code , "کارمند" as type')->get();
        $ShareHolderAccount = ShareHolder::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '<', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , phone , address, code , "شریک" as type')->get();
        $CommissionerAccount = Commissioner::with([
            'balancies' => function ($query) use ($payload) {
                return $query->where('currency_id', $payload->currency->id)
                    ->where('balance', '<', 0);
            }
        ])->whereStatus(true)->selectRaw('id, name , phone , address, code , "کمیشنکار" as type')->get();

        return new GlobalModelResource(
            collect($SupplierAccount)->merge($CommissionerAccount)->merge($ConsigneeAccount)->merge($CustomerAccount)->merge($EmployeeAccount)->merge($ShareHolderAccount)
        );
    }

    public function containsLetterFromBase($input, $base)
    {
        // Create a regex pattern from the base string by taking unique letters
        $pattern = '/[' . preg_quote(join('', array_unique(str_split($base))), '/') . ']/';

        // Check if the input string contains at least one letter from the base string
        return preg_match($pattern, $input);
    }

    public static function search_hr_account(object $payload): JsonResource
    {

        return new GlobalModelResource(
            collect(Supplier::all()->each(fn($account) => $account->type = 'Supplier'))
                ->merge(Customer::all()->each(fn($account) => $account->type = 'Customer'))
                ->merge(Commissioner::all()->each(fn($account) => $account->type = 'Commissioner'))
                ->merge(Employee::all()->each(fn($account) => $account->type = 'Employee'))
                ->merge(ShareHolder::all()->each(fn($account) => $account->type = 'ShareHolder'))
                ->where(function ($account) use ($payload) {
                    $containsLetterFromBase = function ($input, $base) {
                        // Create a regex pattern from the base string by taking unique letters
                        $pattern = '/[' . preg_quote(join('', array_unique(str_split($base))), '/') . ']/';

                        // Check if the input string contains at least one letter from the base string
                        return preg_match($pattern, $input);
                    };
                    return $containsLetterFromBase($payload->filter, $account->name) || $containsLetterFromBase($payload->filter, $account->code);
                })
        );
    }
}
