<?php
namespace App\Reports;

use App\Http\Resources\GlobalModelResource;
use App\Models\Currency;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemBalanceSheet;
use App\Models\ItemCategory;
use App\Models\ItemExport;
use App\Models\ItemPick;
use App\Models\ItemProcessing;
use App\Models\ItemProcessingItems;
use App\Models\ItemProduction;
use App\Models\ItemProductionIngredient;
use App\Models\ItemWastage;
use App\Models\JournalEntry;
use App\Models\PickInventory;
use App\Models\Purchase;
use App\Models\PurchaseDetails;
use App\Models\PurchaseOrders;
use App\Models\ReturnedSaleItems;
use App\Models\Sale;
use App\Models\SaleDetails;
use App\Models\Stock;
use App\Models\Unit;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class StockReports
{
    protected static array $resolveType = [
        'raw-item' => 'خام اجناس',
        'extra-item' => 'متفرقه اجناس',
        'processed-item' => 'تولیدي اجناس',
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
            Unit::whereStatus(true)->get()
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
                    if (isset ($payload->is_inventory)) {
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
                ->select(DB::raw('CONCAT(name,"   |   ",code) as name ,is_on_batch_no, id,is_raw,is_product,is_semi_raw,is_packaging,unit_id'))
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
            ItemWastage::
                when(count($payload->items) > 0, function ($query) use ($payload) {
                    $query->whereIn('item_id', (array) $payload->items);
                })
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )
                ->with(['item', 'stock', 'currency'])->get()
        );
    }

    public static function get_account_purchases_or_sales(object $payload): JsonResource
    {
        return new GlobalModelResource(
            $payload->type->value == 'Suppliers'
            ? Purchase::with(['details', 'currency'])->whereRaw('total_amount > paid_amount && remaining_amount > 0')->where('supplier_id', $payload->account->id)
                ->get()
            : Sale::with(['details', 'currency'])->whereRaw('total_amount > paid_amount && remaining_amount > 0')->where('customer_id', $payload->account->id)->get()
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
                'currency',
                'commissioner'
            ])
                ->where('is_external', 0)
                ->when(
                    $payload->is_filter && $payload->customer,
                    function ($query) use ($payload) {
                        return $query->where('customer_id', $payload->customer->id);
                    }
                )
                ->when(
                    $payload->is_filter && $payload->commissioner,
                    function ($query) use ($payload) {
                        return $query->where('commissioner_id', $payload->commissioner);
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

    public static function get_sale_details_items(object $payload): JsonResource
    {
        return new GlobalModelResource(
            DB::table('sale_details')
                ->join('sales', 'sale_id', 'sales.id')
                ->join('customers', 'sales.customer_id', 'customers.id')
                ->join('currencies', 'sales.currency_id', 'currencies.id')
                ->join('items', 'sale_details.item_id', 'items.id')
                ->join('units', 'sale_details.unit_id', 'units.id')
                ->whereRaw('sales.bill_no LIKE ? AND sale_details.return_quantity < sale_details.quantity', ["%" . $payload->bill_no . "%"])
                ->selectRaw('sale_details.* ,currencies.id as currency,customers.id as customer_id, customers.name as customer , items.name as item , currencies.symbol , sales.bill_no , sales.created_at , units.name as unit , 0 as r_quantity, sale_details.price as r_price, "" as r_remarks, false as is_selected')
                ->get()
        );
    }

    public static function get_refunded_items(): JsonResource
    {
        return new GlobalModelResource(
            ReturnedSaleItems::with(['stock', 'item', 'unit', 'sale_details'])->orderByDesc('id')->get()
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

    public static function search_hold_purchase_by_bill(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Purchase::where('bill_no', 'LIKE', $payload->bill_no)
                ->with(['details'])
                ->whereIsHolded(1)
                ->get()
        );
    }



    public static function get_item_production_report(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemProduction::
                when(count($payload->items), function ($query) use ($payload) {
                    $query->whereIn('product_id', (array) $payload->items);
                })
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )
                ->with(['product', 'currency', 'expenses', 'ingredients'])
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
                ->whereStatus(0)
                ->get()
        );
    }

    public static function get_items_balance_sheet(object $payload): JsonResource
    {
        $default_currency = Currency::where('is_default', 1)->first()->symbol;

        return new GlobalModelResource(
            ItemBalanceSheet::whereIn('item_id', (array) $payload->items)
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )
                ->select(
                    'item_id',
                    DB::raw('SUM(pu_amount) as total_pu_amount'),
                    DB::raw('SUM(pu_quantity) as total_pu_quantity'),
                    DB::raw('SUM(pu_r_quantity) as total_pu_r_quantity'),
                    DB::raw('SUM(pu_r_amount) as total_pu_r_amount'),
                    DB::raw('SUM(s_amount) as total_s_amount'),
                    DB::raw('SUM(s_quantity) as total_s_quantity'),
                    DB::raw('SUM(s_r_quantity) as total_s_r_quantity'),
                    DB::raw('SUM(s_r_amount) as total_s_r_amount'),
                    DB::raw('SUM(profit_amount) as total_profit_amount'),
                    DB::raw('SUM(wa_amount) as total_wa_amount'),
                    DB::raw('SUM(wa_quantity) as total_wa_quantity'),
                    DB::raw('SUM(pr_amount) as total_pr_amount'),
                    DB::raw('SUM(pr_quantity) as total_pr_quantity'),
                    DB::raw('SUM(pr_i_amount) as total_pr_i_amount'),
                    DB::raw('SUM(pr_i_quantity) as total_pr_i_quantity'),
                    DB::raw('SUM(pr_e_amount) as total_pr_e_amount'),
                    DB::raw('SUM(prd_i_amount) as total_prd_i_amount'),
                    DB::raw('SUM(prd_i_quantity) as total_prd_i_quantity'),
                    DB::raw('SUM(prd_e_amount) as total_prd_e_amount'),
                    DB::raw('SUM(prd_in_amount) as total_prd_in_amount'),
                    DB::raw('SUM(prd_in_quantity) as total_prd_in_quantity'),
                )
                ->groupBy('item_id')
                ->get()->each(function ($item) use ($default_currency) {
                    $item->item = Item::whereId($item->item_id)->with('unit')->select(['id', 'unit_id', 'name', 'code'])->first();
                    $item->currency = $default_currency;
                })
        );
    }

    public static function get_item_balance_sheet_in_details(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemBalanceSheet::where('item_id', $payload->items)
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )
                ->get()
        );
    }

    public static function get_item_process_report(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ItemProcessing::when(count($payload->items), function ($query) use ($payload) {
                $query->whereIn('item_id', (array) $payload->items);
            })
                ->when(
                    $payload->start_date && $payload->end_date,
                    function ($query) use ($payload) {
                        return $query->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date]);
                    }
                )
                ->with(['item', 'items', 'expenses', 'unit', 'stock', 'user'])
                ->get()
        );
    }


    public static function get_item_details_report(object $payload) //: JsonResponse
    {

        $logs = collect(PurchaseDetails::with(['unit'])
            ->where('item_id', $payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'purchase_id',
                'unit_id',
                'quantity',
                'price',
                'remarks',
                'created_at'
            ])
            ->each(function ($item) {
                $item->action_type = 'جنس خریداري';
                $purchase = Purchase::whereId($item->purchase_id)->first();
                $item->bill_no = $purchase->bill_no;
                $item->currency = Currency::whereId($purchase->currency_id)->first()->symbol;
            }));


        // then merge all sale details of the selected items in the range of dates with sales

        $logs2 = SaleDetails::with('unit')
            ->whereItemId($payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'sale_id',
                'unit_id',
                'quantity',
                'price',
                'batch_no',
                'discount',
                'profit',
                'remarks',
                'created_at'
            ])
            ->each(function ($item) {
                $item->action_type = 'جنس فروش';
                $sale = Sale::whereId($item->sale_id)->first();
                $item->bill_no = $sale->bill_no;
                $item->currency = Currency::whereId($sale->currency_id)->first()->symbol;
            });




        // and merge all wastages of the item
        $logs3 = ItemWastage::with('item')
            ->whereItemId($payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'currency_id',
                'quantity',
                'item_id',
                'price',
                'remarks',
                'created_at'
            ])
            ->each(function ($item) {
                $item->action_type = 'جنس ضایع';
                $item->currency = Currency::whereId($item->currency_id)->first()->symbol;
                $item->unit = $item->item->unit;
            });

        $logs4 = ItemProcessing::with('unit')
            ->whereItemId($payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'item_id',
                'process_id as bill_no',
                'unit_id',
                'average_price as price',
                'processed_quantity as quantity',
                'created_at'
            ])
            ->each(function ($item) {
                $item->currency = Currency::getDefault()->first()->symbol;
                $item->action_type = 'جنس پروسس';
            });

        // and merge from Process output items 
        $logs5 = ItemProcessingItems::with('unit')
            ->whereItemId($payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'unit_id',
                'item_id',
                'price',
                'item_processing_id',
                'quantity',
                'created_at'
            ])
            ->each(function ($item) {
                $item->bill_no = ItemProcessing::whereId($item->item_processing_id)->first()->process_id;
                $item->currency = Currency::getDefault()->first()->symbol;
                $item->action_type = 'د پروسس لاسته راغلي';
            });

        $logs6 = ItemProduction::with('product')
            ->whereProductId($payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'pe_price as price',
                'product_quantity as quantity',
                'batch_no as bill_no',
                'product_id',
                'created_at'
            ])
            ->each(function ($item) {
                $item->action_type = 'جنس تولید';
                $item->currency = Currency::getDefault()->first()->symbol;
                $item->unit = $item->product->unit;
            });

        $logs7 = ItemProductionIngredient::with('unit')
            ->whereItemId($payload->item)
            ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
            ->get([
                'id',
                'unit_id',
                'quantity',
                'price',
                'production_id',
                'created_at'
            ])
            ->each(function ($item) {
                $item->currency = Currency::getDefault()->first()->symbol;
                $item->bill_no = ItemProduction::whereId($item->production_id)->first()->batch_no;
                $item->action_type = 'د تولید ترکیبي جنس ';
            });

        return response()->json(
            $logs->merge($logs2)
                ->merge($logs3)
                ->merge($logs4)
                ->merge($logs5)
                ->merge($logs6)
                ->merge($logs7)
            ,
            200
        );
    }

    public static function get_purchase_orders(object $payload): JsonResource
    {
        return new GlobalModelResource(
            PurchaseOrders::with(['item', 'supplier', 'unit', 'stock'])->orderByDesc('id')->get()
        );
    }
}
