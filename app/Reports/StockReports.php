<?php
namespace App\Reports;

use App\Http\Resources\GlobalModelResource;
use App\Models\Currency;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemExport;
use App\Models\ItemPick;
use App\Models\ItemProduction;
use App\Models\ItemWastage;
use App\Models\JournalEntry;
use App\Models\PickInventory;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\Unit;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class StockReports
{
    protected static array $resolveType = [
        'raw-item' => 'خام اجناس',
        'extra-item' => 'متفرقه اجناس',
        'processed-item' => 'پیک اجناس',
        'packaging-item' => 'فکیجینګ اجناس',
        'semi-raw-item' => 'نیمه خامو اجناس',
    ];
    public static function get_item_resource(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Item::with(['category', 'unit', 'units', 'ingredients', 'expenses'])->get()
        );
    }



    public static function get_item_category_resource(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            ItemCategory::all()
        );
    }

    public static function get_unit_resource(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Unit::all()
        );
    }
    public static function get_stock_resource(?object $payload = null): JsonResource
    {

        return new GlobalModelResource(
            Stock::all()->each(fn($stock) => $stock->f_type = self::$resolveType[$stock->type])
        );
    }

    public static function get_items_as_items(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Item::with(['units', 'unit'])
                ->when(isset($payload->is_raw), function ($query) use ($payload) {
                    if (isset($payload->is_inventory)) {
                        return $query->with([
                            'inventory'
                        ]);
                    }
                    return $query->with([
                        'expenses' => fn($query) => $query->where('status', 1),
                        'ingredients' => fn($query) => $query->where('status', 1),
                        'inventory'
                    ]);
                })

                ->where('status', 1)
                ->select(DB::raw('CONCAT(name,"   |   ",code) as name , id,is_raw,is_product,is_semi_raw,is_packaging,unit_id'))
                ->get()
        );
    }

    public static function get_stocks_as_items(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Stock::where('status', 1)
                ->get([
                    'id',
                    'name',
                    'type',
                    'is_default',
                ])
        );
    }



    public static function get_stocks_inventory_as_items(): JsonResource
    {
        return new GlobalModelResource(
            Stock::with('inventory')->where('status', 1)->get()
        );
    }

    public static function get_item_picks_resource(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            ItemPick::with('item')->with('composition_items')
                ->paginate(
                    $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
                )
        );
    }





    public static function get_stock_inventory(?object $payload = null): JsonResource
    {
        $defaultCurrency = Currency::where('is_default', 1)->first()->symbol;
        return new GlobalModelResource(
            Inventory::with('item')->where('stock_id', $payload->id)->get()->each(fn($i) => $i->symbol = $defaultCurrency)
        );
    }


    public static function get_item_wastages(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemWastage::with(['item', 'stock', 'currency'])->get()
        );
    }

    public static function get_account_purchases_or_sales(object $payload): JsonResource
    {
        return new GlobalModelResource(
            $payload->type->value == 'Suppliers'
            ? Purchase::with(['details', 'currency'])->where('supplier_id', $payload->account->id)
                ->get()
            : Sale::where('consignee_id', $payload->account->id)->get()
        );
    }

    public static function get_internal_sale_by_id(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Sale::with(['currency', 'details'])
                ->where('bill_no', $payload->id)
                ->first()
        );
    }

    public static function get_internal_purchase_by_id(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Purchase::with(['currency', 'details'])
                ->where('bill_no', $payload->id)
                ->first()
        );
    }

    public static function get_external_sale_by_id(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Sale::with(['currency', 'picks'])
                ->where('bill_no', $payload->id)
                ->first()
        );
    }

    public static function get_purchase_report(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Purchase::with([
                'details',
                'supplier' => function ($query) {
                    return $query->without('balancies');
                },
                'currency'
            ])
                ->when(
                    $payload->is_filter && $payload->supplier,
                    function ($query) use ($payload) {
                        return $query->where('supplier_id', $payload->supplier->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->currency,
                    function ($query) use ($payload) {
                        return $query->where('currency_id', $payload->currency->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->bill_no,
                    function ($query) use ($payload) {
                        return $query->where('bill_no', $payload->bill_no);
                    }
                )
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )->get()
            // ->when(
            //     function () use ($payload) {
            //         return $payload->is_filter && $payload->item;
            //     },
            //     function ($item) use ($payload) {
            //         return collect($item->details)->contains(function ($item) use ($payload) {
            //             return $item->item_id == $payload->item->id;
            //         });
            //     }
            // )
        );
    }

    public static function get_sale_report(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Sale::with([
                'details',
                'customer',
                'currency'
            ])
                ->where('is_external', 0)
                ->when(
                    $payload->is_filter && $payload->customer,
                    function ($query) use ($payload) {
                        return $query->where('customer_id', $payload->customer->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->currency,
                    function ($query) use ($payload) {
                        return $query->where('currency_id', $payload->currency->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->bill_no,
                    function ($query) use ($payload) {
                        return $query->where('bill_no', $payload->bill_no);
                    }
                )
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )->get()
        );
    }
    public static function get_external_sale_report(?object $payload = null): JsonResource
    {
        return new GlobalModelResource(
            Sale::with([
                'details' => function ($query) {
                    return $query->with(['item', 'lot']);
                },
                'consignee',
                'currency'
            ])
                ->where('is_external', 1)
                ->when(
                    $payload->is_filter && $payload->consignee,
                    function ($query) use ($payload) {
                        return $query->where('consignee_id', $payload->consignee->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->currency,
                    function ($query) use ($payload) {
                        return $query->where('currency_id', $payload->currency->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->bill_no,
                    function ($query) use ($payload) {
                        return $query->where('bill_no', $payload->bill_no);
                    }
                )
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )->get()
        );
    }

    public static function get_expense_income_report(object $payload): JsonResource
    {
        return new GlobalModelResource(
            JournalEntry::with('currency')
                ->where('code_id', $payload->code->id)
                ->when(
                    $payload->is_filter && $payload->currency,
                    function ($query) use ($payload) {
                        return $query->where('currency_id', $payload->currency->id);
                    }
                )
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )->get()
        );
    }



    public static function get_pending_purchases(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Purchase::with([
                'currency',
                'details',
                'supplier'
            ])
                ->where('is_finalized', 0)
                ->orderBy('id', 'desc')
                ->get()
        );
    }

    public static function get_pending_lots(object $payload): JsonResource
    {
        return new GlobalModelResource(
            PickInventory::with([
                'item',
                'pick',
            ])
                ->whereRaw('purchase_container_id IS NULL')
                ->get()
        );
    }

    public static function get_total_external_sales(object $payload): JsonResource
    {
        return new GlobalModelResource(
            DB::table('sales')
                ->join('currencies', 'sales.currency_id', 'currencies.id')
                ->where('sales.is_external', '1')
                ->when($payload->range == 'this_month', function ($query) {
                    return $query->whereRaw('YEAR(sales.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)');
                })
                ->when($payload->range == 'this_year', function ($query) {
                    return $query->whereRaw(' YEAR(sales.created_at) = YEAR(CURRENT_DATE, INTERVAL 1 YEAR)');
                })
                ->selectRaw('SUM(sales.total_amount) as amount, currencies.name, currencies.symbol')
                ->groupBy(['currencies.name', 'currencies.symbol'])
                ->get()
        );
    }
    public static function get_total_internal_sales(object $payload): JsonResource
    {
        return new GlobalModelResource(
            DB::table('sales')
                ->join('currencies', 'sales.currency_id', 'currencies.id')
                ->where('sales.is_external', '0')
                ->when($payload->range == 'this_month', function ($query) {
                    return $query->whereRaw('YEAR(sales.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)');
                })
                ->when($payload->range == 'this_year', function ($query) {
                    return $query->whereRaw(' YEAR(sales.created_at) = YEAR(CURRENT_DATE, INTERVAL 1 YEAR)');
                })
                ->selectRaw('SUM(sales.total_amount) as amount, currencies.name, currencies.symbol')
                ->groupBy(['currencies.name', 'currencies.symbol'])
                ->get()
        );
    }
    public static function get_total_expenses(object $payload): JsonResource
    {
        return new GlobalModelResource(
            DB::table('journal_entries')
                ->join('currencies', 'journal_entries.currency_id', 'currencies.id')
                ->when($payload->range == 'this_month', function ($query) {
                    return $query->whereRaw('YEAR(journal_entries.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)');
                })
                ->when($payload->range == 'this_year', function ($query) {
                    return $query->whereRaw(' YEAR(journal_entries.created_at) = YEAR(CURRENT_DATE, INTERVAL 1 YEAR)');
                })
                ->where('credit_type', 'expense')
                ->selectRaw('SUM(journal_entries.debit) as amount, currencies.name, currencies.symbol')
                ->groupBy(['currencies.name', 'currencies.symbol'])
                ->get()
        );
    }
    public static function get_total_incomes(object $payload): JsonResource
    {
        return new GlobalModelResource(
            DB::table('journal_entries')
                ->join('currencies', 'journal_entries.currency_id', 'currencies.id')
                ->when($payload->range == 'this_month', function ($query) {
                    return $query->whereRaw('YEAR(journal_entries.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)');
                })
                ->when($payload->range == 'this_year', function ($query) {
                    return $query->whereRaw(' YEAR(journal_entries.created_at) = YEAR(CURRENT_DATE, INTERVAL 1 YEAR)');
                })
                ->where('debit_type', 'income')
                ->selectRaw('SUM(journal_entries.credit) as amount, currencies.name, currencies.symbol')
                ->groupBy(['currencies.name', 'currencies.symbol'])
                ->get()
        );
    }
    public static function get_total_purchases(object $payload): JsonResource
    {

        return new GlobalModelResource(
            DB::table('purchases')
                ->join('currencies', 'purchases.currency_id', 'currencies.id')
                ->when($payload->range == 'this_month', function ($query) {
                    return $query->whereRaw('YEAR(purchases.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)');
                })
                ->when($payload->range == 'this_year', function ($query) {
                    return $query->whereRaw(' YEAR(purchases.created_at) = YEAR(CURRENT_DATE, INTERVAL 1 YEAR)');
                })
                ->selectRaw('SUM(purchases.total_amount) as amount, currencies.name, currencies.symbol')
                ->groupBy(['currencies.name', 'currencies.symbol'])
                ->get()
        );
    }
    public static function get_total_sale_profits(object $payload): JsonResource
    {
        return new GlobalModelResource(
            DB::table('sales')
                ->join('currencies', 'sales.currency_id', 'currencies.id')
                ->when($payload->range == 'this_month', function ($query) {
                    return $query->whereRaw('YEAR(sales.created_at) = YEAR(CURRENT_DATE - INTERVAL 1 MONTH)');
                })
                ->when($payload->range == 'this_year', function ($query) {
                    return $query->whereRaw(' YEAR(sales.created_at) = YEAR(CURRENT_DATE, INTERVAL 1 YEAR)');
                })
                ->selectRaw('SUM((SELECT SUM(sale_details.profit) as profit from sale_details where sale_details.sale_id = sales.id)) as amount, currencies.name , currencies.symbol')
                ->groupBy(['currencies.name', 'currencies.symbol'])
                ->get()
        );
    }

    public static function search_purchase_by_bill(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Purchase::where('bill_no', 'LIKE', $payload->bill_no)->with(['details'])->get()
        );
    }

    public static function search_sale_by_bill(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Sale::where('bill_no', 'LIKE', $payload->bill_no)->with(['details'])->get()
        );
    }

    public static function get_item_production_report(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemProduction::with(['product', 'currency', 'expenses', 'ingredients'])
                ->get()
        );
    }

    public static function get_exported_item_report(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemExport::withCustomer()
                ->withItems([
                    'item' => fn($query) => $query->select(['id', 'name']),
                    'unit' => fn($query) => $query->select(['id', 'name']),
                    'stock' => fn($query) => $query->select(['id', 'name']),
                ])
                ->withExpenses()
                ->get()
        );
    }

    public static function search_export_by_no(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemExport::withCustomer()
                ->withItems([
                    'item' => fn($query) => $query->select(['id', 'name']),
                    'unit' => fn($query) => $query->select(['id', 'name']),
                    'stock' => fn($query) => $query->select(['id', 'name']),
                ])
                ->withExpenses()
                ->where('export_no', 'LIKE', $payload->export_no)
                ->whereStatus(1)
                ->get()
        );
    }

}
