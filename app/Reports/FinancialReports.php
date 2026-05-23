<?php
namespace App\Reports;

use App\Http\Resources\GlobalModelResource;
use App\Models\Bank;
use App\Models\Currency;
use App\Models\FinanceStatistic;
use App\Models\Till;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class FinancialReports
{

    public static function get_bank_resource(object|null $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Bank::with('balancies')
                ->get()
        );
    }

    public static function get_till_resource(object|null $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Till::with('balancies')
                ->get()
        );
    }

    public static function get_general_balance_sheet(object $payload): mixed
    {
        return response()->json(
            [
                FinanceStatistic::whereRaw('date BETWEEN DATE(?) AND DATE(?)', [$payload->start_date, $payload->end_date])
                    ->selectRaw('SUM(total_amount) as total_amount , SUM(total_expense) as total_expense, SUM(total_refund) as refund, SUM(total_discount) as discount, SUM(total_profit) as profit, department')
                    ->groupBy('department')
                    ->whereType('expense')
                    ->get(),
                FinanceStatistic::whereRaw('date BETWEEN DATE(?) AND DATE(?)', [$payload->start_date, $payload->end_date])
                    ->selectRaw('SUM(total_amount) as total_amount , SUM(total_expense) as total_expense, SUM(total_refund) as refund, SUM(total_discount) as discount, SUM(total_profit) as profit, department')
                    ->groupBy('department')
                    ->whereType('income')
                    ->get()
            ]
        );
    }

    public static function get_general_balance_sheet_loans(): mixed
    {
        $loans = [
            'supplier' => [
                'on_loan' => 0,
                'off_loan' => 0
            ],
            'customer' => [
                'on_loan' => 0,
                'off_loan' => 0,
            ],
            'employee' => [
                'on_loan' => 0,
                'off_loan' => 0,
            ],
            'bank' => [
                'on_loan' => 0,
                'off_loan' => 0,
            ],
            'commissioner' => [
                'on_loan' => 0,
                'off_loan' => 0,
            ],
            'share_holder' => [
                'on_loan' => 0,
                'off_loan' => 0,
            ],
        ];
        $supplierAccount = DB::table('supplier_accounts')
            ->join('suppliers', 'supplier_accounts.supplier_id', 'suppliers.id')
            ->where('suppliers.status', 1)
            ->selectRaw('SUM(supplier_accounts.balance) as balance,supplier_accounts.currency_id')
            ->groupBy('supplier_accounts.currency_id')
            ->get();
        $commissionerAccount = DB::table('commissioner_accounts')
            ->join('commissioners', 'commissioner_accounts.commissioner_id', 'commissioners.id')
            ->where('commissioners.status', 1)
            ->selectRaw('SUM(commissioner_accounts.balance) as balance,commissioner_accounts.currency_id')
            ->groupBy('commissioner_accounts.currency_id')
            ->get();
        $share_holderAccount = DB::table('share_holder_accounts')
            ->join('share_holders', 'share_holder_accounts.share_holder_id', 'share_holders.id')
            ->where('share_holders.status', 1)
            ->selectRaw('SUM(share_holder_accounts.balance) as balance,share_holder_accounts.currency_id')
            ->groupBy('share_holder_accounts.currency_id')
            ->get();
        $customerAccount = DB::table('customer_accounts')
            ->join('customers', 'customer_accounts.customer_id', 'customers.id')
            ->where('customers.status', 1)
            ->selectRaw('SUM(customer_accounts.balance) as balance,customer_accounts.currency_id')
            ->groupBy('customer_accounts.currency_id')
            ->get();
        $employeeAccount = DB::table('employee_accounts')
            ->join('employees', 'employee_accounts.employee_id', 'employees.id')
            ->where('employees.status', 1)
            ->selectRaw('SUM(employee_accounts.balance) as balance,employee_accounts.currency_id')
            ->groupBy('employee_accounts.currency_id')
            ->get();
        $bankAccount = DB::table('bank_accounts')
            ->join('banks', 'bank_accounts.bank_id', 'banks.id')
            ->where('banks.status', 1)
            ->selectRaw('SUM(bank_accounts.balance) as balance,bank_accounts.currency_id')
            ->groupBy('bank_accounts.currency_id')
            ->get();
        foreach ($supplierAccount as $account) {
            if ($account->balance > 0) {
                $loans['supplier']['off_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            } else {
                $loans['supplier']['on_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            }
        }
        foreach ($share_holderAccount as $account) {
            if ($account->balance > 0) {
                $loans['share_holder']['off_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            } else {
                $loans['share_holder']['on_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            }
        }
        foreach ($commissionerAccount as $account) {
            if ($account->balance > 0) {
                $loans['commissioner']['off_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            } else {
                $loans['commissioner']['on_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            }
        }
        foreach ($customerAccount as $account) {
            if ($account->balance < 0) {
                $loans['customer']['off_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            } else {
                $loans['customer']['on_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            }
        }
        foreach ($employeeAccount as $account) {
            if ($account->balance < 0) {
                $loans['employee']['off_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            } else {
                $loans['employee']['on_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            }
        }
        foreach ($bankAccount as $account) {
            if ($account->balance < 0) {
                $loans['bank']['on_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            } else {
                $loans['bank']['off_loan'] += static::__ExchangeCurrency($account->currency_id, $account->balance);
            }
        }
        return response()->json($loans, 200);
    }

    private static function __ExchangeCurrency(int $currency_id, float $amount): float
    {
        $defaultCurrency = Currency::where('is_default', 1)->first();
        if ($defaultCurrency->id != $currency_id) {
            $rates = SettingReports::get_currency_rates();
            foreach ($rates as $rate) {
                if ($rate->currency_id == $currency_id) {
                    $exchanged = (($rate->rate / $rate->amount) / (1 / 1)) * $amount;
                    return $exchanged;
                }
            }
        }
        return $amount;
    }

    public static function get_till_balancies(): JsonResponse
    {
        $tills = Till::with('balancies')->get();
        foreach ($tills as $till) {
            foreach ($till->balancies as $balance) {
                $currency = Currency::where('id', $balance->currency_id)->first();
                $balance->symbol = $currency->symbol;
                $balance->currency = $currency->name;
            }
        }
        return response()->json($tills, 200);
    }
}
