<?php
namespace App\Actions;

use App\Events\OnUserAction;
use App\Events\UniversalTransactionEvent;
use App\Http\Requests\CreateExportRequest;
use App\Http\Requests\CreateItemRequest;
use App\Http\Requests\CreateLotRequest;
use App\Http\Requests\CreateProcessRequest;
use App\Http\Requests\CreatePurchaseRequest;
use App\Http\Requests\CreateStockRequest;
use App\Models\Currency;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemBalanceSheet;
use App\Models\ItemCategory;
use App\Models\ItemExpense;
use App\Models\ItemExport;
use App\Models\ItemExportDetails;
use App\Models\ItemExportExpenses;
use App\Models\ItemIngredient;

use App\Models\ItemProcessing;
use App\Models\ItemProcessingExpenses;
use App\Models\ItemProcessingItems;
use App\Models\ItemProduction;
use App\Models\ItemProductionExpense;
use App\Models\ItemProductionIngredient;
use App\Models\ItemUnitMeasurement;
use App\Models\ItemWastage;
use App\Models\Purchase;
use App\Models\PurchaseDetails;
use App\Models\PurchaseOrders;
use App\Models\ReturnedSaleItems;
use App\Models\Sale;
use App\Models\SaleDetails;
use App\Models\Stock;
use App\Models\SystemInfo;
use App\Reports\SettingReports;
use App\Reports\StockReports;
use App\Traits\HasBalance;
use App\Traits\HasInventory;
use App\Traits\HasLedger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockActions
{
    use HasInventory, HasBalance, HasLedger;

    private static function exchange_currency($currency, $amount)
    {
        $exchanged = $amount;
        $default_currency = Currency::getDefault()->first()->id;

        if ($currency == $default_currency) {
            return $exchanged;
        }

        $rates = SettingReports::get_currency_rates();

        foreach ($rates as $rate) {
            if ($rate->currency_id == $currency) {
                $exchanged = (($rate->amount / $rate->rate) / (1 / 1)) * (float) $amount;
                return $exchanged;
            }
        }

        return $exchanged;
    }
    public static function commit_item_transaction(object|array $payload): void
    {
        $is_record = ItemBalanceSheet::whereItemId($payload->item_id)->whereDate('date', date('Y-m-d', strtotime('today')))->first();

        if ($is_record) {
            $item = ItemBalanceSheet::find($is_record->id);
            $item->updateRecord($item, $payload)->save();
        } else
            ItemBalanceSheet::create((array) $payload);
    }

    public static function discharge_purchase_bills(Request $request): JsonResponse
    {

        for ($i = 0; $i < count($request->bills); $i++) {
            $purchase = Purchase::find($request->bills[$i]);
            $purchase->paid_amount = $purchase->total_amount;
            $purchase->remaining_amount = 0;
            $purchase->save();

        }

        return response()->json([true], 200);
    }

    public static function store_item(CreateItemRequest $createItemRequest)
    {
        DB::beginTransaction();
        $item = $createItemRequest->is_update ? Item::find($createItemRequest->id) : new Item();
        $item->name = $createItemRequest->name;
        $item->code = $createItemRequest->code;
        $item->item_category_id = $createItemRequest->type;
        $item->unit_id = is_array($createItemRequest->unit) ? $createItemRequest->unit['id'] : $createItemRequest->unit;
        $item->is_raw = false;
        $item->is_product = false;
        $item->is_packaging = false;
        $item->is_semi_raw = false;
        $item->is_on_batch_no = $createItemRequest->is_on_batch_no;
        $item['is_' . $createItemRequest->category] = true;
        $item->created_user_id = auth()->id();
        $item->save();

        if (!$createItemRequest->is_update && $createItemRequest->stock && $createItemRequest->quantity) {
            $inventory = self::create_inventory(
                $createItemRequest->stock,
                $item->id,
                floatval($createItemRequest->quantity),
                $createItemRequest->float('price'),
                0,
                $createItemRequest->batch_no
            );

            self::commit_item_transaction((object) [
                'item_id' => $item->id,
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                'pu_amount' => $inventory->total_amount,
                'pu_quantity' => $createItemRequest->quantity,
                'date' => date('Y-m-d', strtotime('today'))
            ]);

            UniversalTransactionEvent::dispatch((object) [
                'total_amount' => $inventory->total_amount,
                'discount_amount' => 0,
                'discount' => 0,
                'discount_type' => (bool) false,
                'refund' => 0,
                'profit' => 0,
                'department' => 'ITEM-OLD-STOCK',
                'type' => 'expense',
                'currency' => Currency::where('is_default', 1)->first()->id
            ]);
        }

        DB::commit();
        // OnUserAction::dispatch(
        //     auth()->id(),
        //     'ITEM-' . ($createItemRequest->is_update ? 'UPDATED' : 'CREATED'),
        //     $createItemRequest->name
        // );
        return StockReports::get_item_resource();
    }
    public static function store_item_category(Request $request)
    {

        $request->validate([
            'name' => 'required|unique:item_categories,name' . (request()->input('is_update') ? ',' . request()->input("id") . ',id' : '')
        ]);

        $category = $request->is_update ? ItemCategory::find($request->id) : new ItemCategory();
        $category->name = $request->name;
        $category->save();

        return StockReports::get_item_category_resource();
    }

    public static function store_item_units(Request $request)
    {

        $request->validate([
            'item' => 'required|array',
            'unit' => 'required|numeric',
            //|unique:item_unit_measurements,unit_id',
            'equivalent' => 'required|numeric|min:1',
            'quantity' => 'required|numeric|min:1',
        ]);

        $unit = new ItemUnitMeasurement();
        $unit->item_id = $request->item['id'];
        $unit->unit_id = $request->unit;
        $unit->equivalent = $request->equivalent;
        $unit->quantity = $request->quantity;
        $unit->save();

        return ItemUnitMeasurement::with(['unit'])->where('item_id', $request->item['id'])->get();
    }

    public static function store_item_pruduction_formola(Request $request)
    {
        $request->validate([
            'product_id' => 'required|numeric|min:1',
            'item' => 'required|numeric',
            //|unique:item_ingredients,item_id' . (request()->input('is_update') ? ',' . request()->input("id") . ',id' : ''),
            'unit' => 'required|array',
            'quantity' => 'required|numeric'
        ]);

        $ingredient = $request->is_update ? ItemIngredient::find($request->id) : new ItemIngredient();
        $ingredient->item_id = $request->item;
        $ingredient->product_id = $request->product_id;
        $ingredient->unit_id = $request->unit['id'];
        $ingredient->quantity = $request->quantity;
        $ingredient->save();

        return ItemIngredient::with(['item', 'unit'])->get();

    }

    public static function store_item_pruduction_expense(Request $request)
    {
        $request->validate([
            'expense' => 'required|array',
            'currency' => 'required|array',
            'amount' => 'required|numeric|min:1',
            'product_id' => 'required|numeric|min:1'
        ]);

        $expense = $request->is_update ? ItemExpense::find($request->id) : new ItemExpense();
        $expense->expense_id = $request->expense['id'];
        $expense->currency_id = $request->currency['id'];
        $expense->amount = $request->amount;
        $expense->product_id = $request->product_id;
        $expense->save();

        return ItemExpense::with(['currency', 'expense'])->get();
    }
    public static function store_stock(CreateStockRequest $createStockRequest)
    {
        DB::beginTransaction();

        $stock = $createStockRequest->is_update ? Stock::find($createStockRequest->id) : new Stock();
        $stock->name = $createStockRequest->name;
        $stock->type = $createStockRequest->type;
        $stock->owner = $createStockRequest->owner;
        $stock->address = $createStockRequest->address;
        $stock->created_user_id = auth()->id();
        $stock->save();


        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'STOCK-' . ($createStockRequest->is_update ? 'UPDATED' : 'CREATED'),
            $createStockRequest->name
        );
        return StockReports::get_stock_resource();
    }

    public static function set_default_stock(Request $request)
    {
        $request->validate([
            'id' => 'required|numeric|gt:0'
        ]);

        DB::update('UPDATE stocks SET is_default = 0 WHERE type = ? AND  is_default = 1 ', [$request->type]);
        $stock = Stock::find($request->id);
        $stock->is_default = 1;
        $stock->save();
        OnUserAction::dispatch(
            auth()->id(),
            'STOCK-SETED-TO-DEFAULT',
            $stock->name
        );
        return StockReports::get_stock_resource();
    }

    public static function store_new_purchase(CreatePurchaseRequest $request)
    {
        DB::beginTransaction();
        $purchase = new Purchase();
        $purchase->currency_id = $request->currency;
        $purchase->supplier_id = $request->supplier['id'];
        $purchase->remarks = $request->remarks;
        $purchase->total_amount = $request->total_amount;
        $purchase->expense_amount = $request->expense_amount;
        $purchase->remaining_amount = $request->total_amount;
        $purchase->created_user_id = auth()->id();
        $purchase->bill_no = $request->bill_no;
        $purchase->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $purchase->save();
        $total_quantity = 0;
        $purchase_id = DB::table('purchases')->latest('id')->first()->id;
        foreach ($request->Details as $item) {

            $details = new PurchaseDetails();
            $details->item_id = $item['item']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->price = floatval($item['price']);
            $details->quantity = floatval($item['quantity']);
            $details->remarks = $item['remarks'];
            $details->purchase_id = $purchase_id;
            $details->save();

            $units = collect($item['item']['units']);
            $cunit = $units->where('unit_id', $item['unit']['id'])->first();
            $total_quantity += $item['quantity'];
            $quantity = ($item['item']['unit_id'] == $item['unit']['id']
                ? $item['quantity']
                : ($item['quantity'] / $cunit['quantity']) * $cunit['equivalent']
            );
            $price = ($item['item']['unit_id'] == $item['unit']['id']
                ? self::exchange_amount_to_currency(
                    $request->currency,
                    floatval($item['price'])
                )
                : (self::exchange_amount_to_currency(
                    $request->currency,
                    floatval($item['price'])
                ) / $cunit['quantity']) * $cunit['equivalent']
            ) + (($request->expense_amount / count($request->Details)) / $item['quantity']);
            if (
                self::is_in_stock_exist(
                    $item['stock']['id'],
                    $item['item']['id'],
                )
            ) {
                $inventory = self::update_item_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    false
                );
            } else {
                $inventory = self::create_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    $price,
                );
            }

            self::commit_item_transaction((object) [
                'item_id' => $item['item']['id'],
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                'pu_amount' => ($quantity * $price),
                'pu_quantity' => $quantity,
                'date' => date('Y-m-d', strtotime('today'))
            ]);

        }

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['SupplierAccount'](),
            $request->currency,
            $request->supplier['id'],
            $request->total_amount,
            'supplier_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['SupplierLedger'](),
            $request->supplier['id'],
            'supplier_id',
            $request->currency,
            null,
            'ITEM-PURCHASE',
            $balance,
            0,
            $request->total_amount,
            $request->remarks,
            false,
            $request->bill_no,
            (object) [
                'key' => 'created_at',
                'value' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
            ]
        );


        if ($request->CommissionerPartition['commissioner']) {
            $balance = self::update_account_balance(
                new AccountsActions::$modelNameResolver['CommissionerAccount'](),
                $request->currency,
                $request->CommissionerPartition['commissioner'],
                $request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount'],
                'commissioner_id',
                false
            );
            self::create_new_statement(
                new AccountsActions::$modelNameResolver['CommissionerLedger'](),
                $request->CommissionerPartition['commissioner'],
                'commissioner_id',
                $request->currency,
                null,
                'ITEM-PURCHASE-COMMISSION',
                $balance,
                0,
                $request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount'],
                'د ( ' . $request->bill_no . ' ) بیل نمبر پر اساس ( ' . ($request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount']) . ' )  بردګي ',
                false,
                null,
                (object) [
                    'key' => 'created_at',
                    'value' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
                ]
            );
        }

        UniversalTransactionEvent::dispatch((object) [
            'total_amount' => $request->total_amount,
            'discount_amount' => 0,
            'discount' => 0,
            'discount_type' => (bool) false,
            'refund' => 0,
            'profit' => 0,
            'expense' => ($request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount']) + $request->expense_amount,
            'department' => 'ITEM-PURCHASE',
            'type' => 'expense',
            'currency' => $request->currency
        ]);

        DB::commit();
        // OnUserAction::dispatch(
        //     auth()->id(),
        //     'ITEM-PURCHASE-CREATED',
        //     'bill No = ' . $request->bill_no
        // );
        return $purchase_id;

    }
    public static function hold_purchase(CreatePurchaseRequest $request)
    {
        DB::beginTransaction();
        $system_info = SystemInfo::find(1);
        $purchase = new Purchase();
        $purchase->currency_id = $request->currency;
        $purchase->supplier_id = $request->supplier['id'];
        $purchase->remarks = $request->remarks;
        $purchase->total_amount = $request->total_amount;
        $purchase->expense_amount = $request->expense_amount;
        $purchase->remaining_amount = $request->total_amount;
        $purchase->created_user_id = auth()->id();
        $purchase->is_added_to_stock = $request->is_added_to_stock;
        $purchase->bill_no = $request->bill_no;
        $purchase->is_holded = true;
        $purchase->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $purchase->save();
        $total_quantity = 0;
        $purchase_id = DB::table('purchases')->latest('id')->first()->id;
        foreach ($request->Details as $item) {

            $details = new PurchaseDetails();
            $details->item_id = $item['item']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->price = floatval($item['price']);
            $details->quantity = floatval($item['quantity']);
            $details->remarks = $item['remarks'];
            $details->purchase_id = $purchase_id;
            $details->save();

            if ($request->is_added_to_stock) {
                $units = collect($item['item']['units']);
                $cunit = $units->where('unit_id', $item['unit']['id'])->first();
                $total_quantity += $item['quantity'];
                $quantity = ($item['item']['unit_id'] == $item['unit']['id']
                    ? $item['quantity']
                    : ($item['quantity'] / $cunit['quantity']) * $cunit['equivalent']
                );
                $price = ($item['item']['unit_id'] == $item['unit']['id']
                    ? self::exchange_amount_to_currency(
                        $request->currency,
                        floatval($item['price'])
                    )
                    : (self::exchange_amount_to_currency(
                        $request->currency,
                        floatval($item['price'])
                    ) / $cunit['quantity']) * $cunit['equivalent']
                );
                if (
                    self::is_in_stock_exist(
                        $item['stock']['id'],
                        $item['item']['id'],
                    )
                ) {
                    $inventory = self::update_item_inventory(
                        $item['stock']['id'],
                        $item['item']['id'],
                        $quantity,
                        ($quantity * $price),
                        $price,
                        false
                    );
                } else {
                    $inventory = self::create_inventory(
                        $item['stock']['id'],
                        $item['item']['id'],
                        $quantity,
                        $price,
                    );
                }


            }

        }

        DB::commit();

        // OnUserAction::dispatch(
        //     auth()->id(),
        //     'ITEM-PURCHASE-CREATED',
        //     'bill No = ' . $request->bill_no
        // );

        return $purchase_id;

    }

    public static function un_hold_purchase(Request $request): mixed
    {
        DB::beginTransaction();

        $system_info = SystemInfo::find(1);

        $purchase = Purchase::find($request->purchase_id);
        $purchase->is_holded = false;
        $purchase->save();

        $total_quantity = 0;

        $purchase_id = $request->purchase_id;
        foreach ($request->Details as $item) {

            if (!$purchase->is_added_to_stock) {
                $units = collect($item['item']['units']);
                $cunit = $units->where('unit_id', $item['unit']['id'])->first();
                $total_quantity += $item['quantity'];
                $quantity = ($item['item']['unit_id'] == $item['unit']['id']
                    ? $item['quantity']
                    : ($item['quantity'] / $cunit['quantity']) * $cunit['equivalent']
                );
                $price = ($item['item']['unit_id'] == $item['unit']['id']
                    ? self::exchange_amount_to_currency(
                        $request->currency,
                        floatval($item['price'])
                    )
                    : (self::exchange_amount_to_currency(
                        $request->currency,
                        floatval($item['price'])
                    ) / $cunit['quantity']) * $cunit['equivalent']
                );
                if (
                    self::is_in_stock_exist(
                        $item['stock']['id'],
                        $item['item']['id'],
                    )
                ) {
                    $inventory = self::update_item_inventory(
                        $item['stock']['id'],
                        $item['item']['id'],
                        $quantity,
                        ($quantity * $price),
                        $price,
                        false
                    );
                } else {
                    $inventory = self::create_inventory(
                        $item['stock']['id'],
                        $item['item']['id'],
                        $quantity,
                        $price,
                    );
                }
            }

            self::commit_item_transaction((object) [
                'item_id' => $item['item']['id'],
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                'pu_amount' => ($quantity * $price),
                'pu_quantity' => $quantity,
                'date' => date('Y-m-d', strtotime('today'))
            ]);

        }

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['SupplierAccount'](),
            $request->currency,
            $request->supplier['id'],
            $request->total_amount,
            'supplier_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['SupplierLedger'](),
            $request->supplier['id'],
            'supplier_id',
            $request->currency,
            null,
            'ITEM-PURCHASE',
            $balance,
            0,
            $request->total_amount,
            '',
            false,
            $request->bill_no
        );




        if ($request->CommissionerPartition['commissioner']) {
            $balance = self::update_account_balance(
                new AccountsActions::$modelNameResolver['CommissionerAccount'](),
                $request->currency,
                $request->CommissionerPartition['commissioner'],
                $request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount'],
                'commissioner_id',
                false
            );
            self::create_new_statement(
                new AccountsActions::$modelNameResolver['CommissionerLedger'](),
                $request->CommissionerPartition['commissioner'],
                'commissioner_id',
                $request->currency,
                null,
                'ITEM-PURCHASE-COMMISSION',
                $balance,
                0,
                $request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount'],
                'د ( ' . $request->bill_no . ' ) بیل نمبر پر اساس ( ' . ($request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount']) . ' )  بردګي ',
                false,
            );
        }

        UniversalTransactionEvent::dispatch((object) [
            'total_amount' => $request->total_amount,
            'discount_amount' => 0,
            'discount' => 0,
            'discount_type' => (bool) false,
            'refund' => 0,
            'profit' => 0,
            'expense' => $request->CommissionerPartition['is_on_quantity'] == 'true' ? floatval($request->CommissionerPartition['amount']) * $total_quantity : $request->CommissionerPartition['amount'],
            'department' => 'ITEM-PURCHASE',
            'type' => 'expense',
            'currency' => $request->currency
        ]);

        DB::commit();

        return 'success';
    }
    public static function update_purchase(Request $request)
    {
        DB::beginTransaction();
        $purchase = Purchase::find($request->purchase_id);

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['SupplierAccount'](),
            $request->currency,
            $request->supplier['id'],
            $request->total_amount - $purchase->total_amount,
            'supplier_id',
            false
        );

        UniversalTransactionEvent::dispatch((object) [
            'total_amount' => $request->float('total_amount') - $purchase->total_amount >= 0 ? $request->float('total_amount') - $purchase->total_amount : 0,
            'discount_amount' => 0,
            'discount' => 0,
            'discount_type' => (bool) false,
            'refund' => $purchase->total_amount - $request->float('total_amount') >= 0 ? $purchase->total_amount - $request->float('total_amount') : 0,
            'department' => 'ITEM-PURCHASE',
            'currency' => $request->currency,
            'expense' => 0,
            'type' => 'expense'
        ]);


        self::create_new_statement(
            new AccountsActions::$modelNameResolver['SupplierLedger'](),
            $request->supplier['id'],
            'supplier_id',
            $request->currency,
            null,
            'ITEM-PURCHASE-EDIT',
            $balance,
            0,
            $request->total_amount - $purchase->total_amount,
            '',
            false,
            $request->bill_no,
            (object) [
                'key' => 'created_at',
                'value' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
            ]
        );


        $purchase->currency_id = $request->currency;
        $purchase->remarks = $request->remarks;
        $purchase->total_amount = $request->total_amount;
        $purchase->expense_amount = $request->expense_amount;
        $purchase->remaining_amount = $request->total_amount;
        $purchase->created_user_id = auth()->id();
        $purchase->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $purchase->save();
        $total_quantity = 0;
        $purchase_id = $request->is_update ? $request->purchase_id : DB::table('purchases')->latest('id')->first()->id;
        foreach ($request->Details as $item) {

            $details = $item['is_update'] ? PurchaseDetails::find($item['id']) : new PurchaseDetails();

            $total_quantity += floatval($item['quantity']);
            $units = collect($item['item']['units']);
            $cunit = $units->where('unit_id', $item['unit']['id'])->first();
            $quantity = (($item['item']['unit_id'] == $item['unit']['id']
                ? $item['quantity']
                : ($item['quantity'] / $cunit['quantity']) * $cunit['equivalent']
            ));

            $price = ($item['item']['unit_id'] == $item['unit']['id']
                ? self::exchange_amount_to_currency(
                    $request->currency,
                    floatval($item['price'])
                )
                : (self::exchange_amount_to_currency(
                    $request->currency,
                    floatval($item['price'])
                ) / $cunit['quantity']) * $cunit['equivalent']
            ) + (($request->expense_amount / count($request->Details)) / $item['quantity']);

            self::commit_item_transaction((object) [
                'item_id' => $item['item']['id'],
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                'pu_amount' => $item['is_update'] ? (($details->quantity * $details->price) - ($quantity * $price) <= 0 ? ($quantity * $price) - ($details->quantity * $details->price) : 0) : ($quantity * $price),
                'pu_quantity' => $item['is_update'] ? ($details->quantity - $quantity <= 0 ? $quantity - $details->quantity : 0) : $quantity,
                'pu_r_quantity' => $item['is_update'] ? ($details->quantity - $quantity >= 0 ? $details->quantity - $quantity : 0) : 0,
                'pu_r_amount' => $item['is_update'] ? (($details->quantity * $details->price) - ($quantity * $price) >= 0 ? ($details->quantity * $details->price) - ($quantity * $price) : 0) : 0,
                'date' => date('Y-m-d', strtotime('today'))
            ]);

            $quantity = $item['is_update'] ? $quantity - $details->quantity : $quantity;


            if (
                self::is_in_stock_exist(
                    $item['stock']['id'],
                    $item['item']['id'],
                )
            ) {
                $inventory = self::update_item_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    false
                );
            } else if (!$item['is_update']) {
                $inventory = self::create_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    $price,
                );
            }



            $details->item_id = $item['item']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->price = floatval($item['price']);
            $details->quantity = floatval($item['quantity']);
            $details->remarks = $item['remarks'];
            $details->purchase_id = $purchase_id;
            $details->save();


        }

        DB::commit();
        // OnUserAction::dispatch(
        //     auth()->id(),
        //     'ITEM-PURCHASE-EDITED',
        //     'bill No = ' . $purchase->bill_no
        // );
        return $purchase->id;
    }

    public static function create_new_item_lot(CreateLotRequest $request)
    {

        DB::beginTransaction();

        if (
            self::is_in_stock_exist(
                $request->pick_stock['id'],
                $request->item['id'],
                $request->batch_no ?? false
            )
        ) {
            $inventory = self::update_item_inventory(
                $request->pick_stock['id'],
                $request->item['id'],
                floatval($request->product_quantity),
                0,
                $request->float('pe_price'),
                false,
                (object) [
                    (object) [
                        'key' => 'final_price',
                        'value' => ($request->float('pe_price') * $request->float('profit') / 100) + $request->float('pe_price'),
                    ]
                ],
                $request->batch_no ?? false
            );
        } else {
            $inventory = self::create_inventory(
                $request->pick_stock['id'],
                $request->item['id'],
                floatval($request->product_quantity),
                $request->float('pe_price'),
                0,
                $request->batch_no ?? null,
                (object) [
                    (object) [
                        'key' => 'final_price',
                        'value' => ($request->float('pe_price') * $request->float('profit') / 100) + $request->float('pe_price'),
                    ]
                ]
            );
        }

        self::commit_item_transaction((object) [
            'item_id' => $request->item['id'],
            'currency_id' => Currency::where('is_default', 1)->first()->id,
            'prd_i_amount' => $request->product_quantity * $inventory->price,
            'prd_i_quantity' => $request->product_quantity,
            'prd_e_amount' => $request->total_expense,
            'date' => date('Y-m-d', strtotime('today'))
        ]);

        $production = new ItemProduction();
        $production->product_id = $request->item['id'];
        $production->stock_id = $request->pick_stock['id'];
        $production->product_quantity = $request->product_quantity;
        $production->pe_price = $request->pe_price;
        $production->profit = $request->profit;
        $production->batch_no = $request->batch_no;
        $production->currency_id = Currency::where('is_default', 1)->first()->id;
        $production->created_user_id = auth()->id();
        $production->total_expense = $request->total_expense;
        $production->total_package_cost = $request->total_package_cost;
        $production->save();

        $id = DB::table('item_productions')->max('id');
        foreach ($request->expenses as $expense) {
            $expense = (object) $expense;
            $exp = new ItemProductionExpense();
            $exp->expense_id = $expense->expense['id'];
            $exp->currency_id = $expense->currency_id;
            $exp->amount = $expense->amount;
            $exp->production_id = $id;
            $exp->save();
        }

        $packaging_stock = Stock::where(['type' => 'packaging-item', 'is_default' => 1])->first()->id;
        $sem_raw_stock = Stock::where(['type' => 'semi-raw-item', 'is_default' => 1])->first()->id;
        $product_stock = Stock::where(['type' => 'processed-item', 'is_default' => 1])->first()->id;
        foreach ($request->ingredients as $ingredient) {
            $ingredient = (object) $ingredient;

            $ingr = new ItemProductionIngredient();
            $ingr->item_id = $ingredient->item['id'];
            $ingr->unit_id = $ingredient->unit['id'];
            $ingr->price = $ingredient->price;
            $ingr->quantity = $ingredient->quantity;
            $ingr->production_id = $id;
            $ingr->save();

            $units = collect($ingredient->item['units']);
            $cunit = $units->where('unit_id', $ingredient->unit['id'])->first();
            $quantity = ($ingredient->item['unit_id'] == $ingredient->unit['id']
                ? $ingredient->quantity
                : ($ingredient->quantity / $cunit->quantity) * $cunit->equivalent
            );
            $price = ($ingredient->item['unit_id'] == $ingredient->unit['id']
                ? $ingredient->price
                : ($ingredient->price / $cunit->quantity) * $cunit->equivalent
            );
            if (
                self::check_availability(
                    $ingredient->item['is_semi_raw'] == 1 ? $sem_raw_stock : ($ingredient->item['is_product'] ? $product_stock : $packaging_stock),
                    $ingredient->item['id'],
                    (float) ($ingredient->is_on_p_d ? $quantity * $request->float('product_quantity') : $quantity),
                    true
                )
            ) {
                return response()->json([
                    'message' => 'نوموړي تعداد د پیکونو زیات دي د ګدام تر موجودي'
                ], 412);
            } else {

                $inventory = self::update_item_inventory(
                    $ingredient->item['is_semi_raw'] == 1 ? $sem_raw_stock : ($ingredient->item['is_product'] ? $product_stock : $packaging_stock),
                    $ingredient->item['id'],
                    ($ingredient->is_on_p_d ? $quantity * $request->float('product_quantity') : $quantity),
                    0,
                    $price,
                    true
                );

                self::commit_item_transaction((object) [
                    'item_id' => $ingredient->item['id'],
                    'currency_id' => Currency::where('is_default', 1)->first()->id,
                    'prd_in_amount' => ($request->product_quantity * $quantity) * $inventory->price,
                    'prd_in_quantity' => ($request->product_quantity * $quantity),
                    'date' => date('Y-m-d', strtotime('today'))
                ]);

            }

        }


        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-Producted-CREATED',
            ''
        );

        return 'success';
    }

    public static function create_new_item_process(CreateProcessRequest $request): mixed
    {

        DB::beginTransaction();

        $units = collect($request->item['units']);
        $cunit = $units->where('unit_id', $request->unit['id'])->first();
        $quantity = ($request->item['unit_id'] == $request->unit['id']
            ? $request->processed_quantity
            : ($request->processed_quantity / $cunit->processed_quantity) * $cunit->equivalent
        );
        $price = ($request->item['unit_id'] == $request->unit['id']
            ? ($request->pe_price['total_amount'] / $request->pe_price['quantity'])
            : (($request->pe_price['total_amount'] / $request->pe_price['quantity']) / $cunit->processed_quantity) * $cunit->equivalent
        );
        if (
            self::check_availability(
                $request->raw_stock['id'],
                $request->item['id'],
                (float) ($quantity),
                true
            )
        ) {
            return response()->json([
                'message' => 'نوموړي تعداد د خام جنس زیات دي د ګدام تر موجودي'
            ], 412);
        } else {
            $inventory = self::update_item_inventory(
                $request->raw_stock['id'],
                $request->item['id'],
                ($quantity),
                0,
                $price,
                true
            );

            $total_expense = 0;


        }


        $process = new ItemProcessing();
        $process->setData($request);
        $process->save();

        $pid = $process->getConnection()->getPdo()->lastInsertId();

        foreach ($request->expenses as $expense) {
            $expense = (object) $expense;
            $exp = new ItemProcessingExpenses();
            $exp->expense_id = $expense->expense['id'];
            $exp->currency_id = $expense->currency_id;
            $exp->amount = $expense->amount;
            $exp->item_processing_id = $pid;
            $exp->save();

            $total_expense += self::exchange_amount_to_currency($expense->currency_id, $expense->amount);
        }



        self::commit_item_transaction((object) [
            'item_id' => $request->item['id'],
            'currency_id' => Currency::where('is_default', 1)->first()->id,
            'pr_amount' => ($quantity - $request->wastage_quantity) * $inventory->price,
            'pr_quantity' => ($quantity - $request->wastage_quantity),
            'wa_quantity' => $request->wastage_quantity,
            'wa_amount' => $request->wastage_quantity * $inventory->price,
            'pr_e_amount' => $total_expense,
            'date' => date('Y-m-d', strtotime('today'))
        ]);

        $semi_raw_stock = Stock::where(['type' => 'semi-raw-item', 'is_default' => 1])->first()->id;


        $wastage = new ItemWastage();
        $wastage->item_id = $request->item['id'];
        $wastage->stock_id = $request->raw_stock['id'];
        $wastage->quantity = $request->wastage_quantity;
        $wastage->price = $price;
        $wastage->currency_id = Currency::where('is_default', 1)->first()->id;
        $wastage->remarks = ' د ' . $request->process_id . ' پروسس ضایعات';
        $wastage->created_user_id = auth()->id();
        $wastage->save();

        foreach ($request->items as $item) {

            (new ItemProcessingItems())->setData((object) $item, $pid)->save();

            $units = collect($item['item']['units']);
            $cunit = $units->where('unit_id', $item['unit']['id'])->first();
            $quantity = ($item['item']['unit_id'] == $item['unit']['id']
                ? $item['quantity']
                : ($item['quantity'] / $cunit['quantity']) * $cunit['equivalent']
            );

            $price = ($item['item']['unit_id'] == $item['unit']['id']
                ? $item['price']
                : ($item['price'] / $cunit['quantity']) * $cunit['equivalent']
            );

            if (
                self::is_in_stock_exist(
                    $semi_raw_stock,
                    $item['item']['id'],
                )
            ) {
                $inventoryS = self::update_item_inventory(
                    $semi_raw_stock,
                    $item['item']['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    false
                );
            } else {
                $inventoryS = self::create_inventory(
                    $semi_raw_stock,
                    $item['item']['id'],
                    $quantity,
                    $price,
                );
            }

            self::commit_item_transaction((object) [
                'item_id' => $item['item']['id'],
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                'pr_i_amount' => $quantity * $inventoryS->price,
                'pr_i_quantity' => $quantity,
                'date' => date('Y-m-d', strtotime('today'))
            ]);

        }



        DB::commit();

        return true;
    }
    public static function store_new_internal_sale(Request $request)
    {
        $request->validate([
            'customer' => 'required|array',
            'currency' => 'required|numeric',
            'bill_no' => 'required|numeric',
            'Items' => 'required|array',
            'date' => 'required|date'
        ]);

        DB::beginTransaction();
        $system_info = SystemInfo::find(1);

        $sale = new Sale();
        $sale->customer_id = $request->customer['id'];
        $sale->currency_id = $request->currency;
        $sale->remarks = $request->remarks;
        $sale->created_user_id = auth()->id();
        $sale->total_amount = $request->total_amount;
        $sale->remaining_amount = $request->total_amount - $request->discount_amount;
        $sale->discount_amount = $request->discount_amount;
        $sale->bill_no = $system_info->sale_no;
        if ($request->VisitorPartition['visitor'])
            $sale->commissioner_id = $request->VisitorPartition['visitor'];
        $sale->is_external = 0;
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();

        $total_quantity = 0;
        $total_profit = 0;
        $sale_id = DB::table('sales')->max('id');
        foreach ($request->Items as $item) {

            $details = new SaleDetails();
            $details->item_id = $item['item']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->quantity = $item['quantity'];
            $details->price = $item['price'];
            $details->profit = $item['profit'];
            $details->discount = $item['discount'] ?? 0;
            $details->batch_no = !empty($item['batch_item']) ? $item['batch_item']['batch_no'] : null;
            $details->remarks = $item['remarks'];
            $total_profit += floatval($item['profit']) - $item['discount'];
            $details->sale_id = $sale_id;
            $details->save();

            $item = (object) $item;

            $total_quantity += $item->quantity;

            $units = collect($item->item['units']);
            $cunit = (object) $units->where('unit_id', $item->unit['id'])->first();
            $quantity = ($item->item['unit_id'] == $item->unit['id']
                ? $item->quantity
                : ($item->quantity / $cunit->quantity) * $cunit->equivalent
            );
            $price = ($item->item['unit_id'] == $item->unit['id']
                ? $item->price
                : ($item->price / $cunit->quantity) * $cunit->equivalent
            );

            if (
                self::check_availability(
                    $item->stock['id'],
                    $item->item['id'],
                    (float) $quantity,
                    true,
                    ($item->batch_item && !empty($item->batch_item) ? $item->batch_item['batch_no'] : false)
                )
            ) {
                return response()->json([
                    'message' => 'نوموړي تعداد د پیکونو زیات دي د ګدام تر موجودي'
                ], 412);
            } else {

                $inventory = self::update_item_inventory(
                    $item->stock['id'],
                    $item->item['id'],
                    $quantity,
                    0,
                    $price,
                    true,
                    [],
                    $item->batch_item && !empty($item->batch_item) ? $item->batch_item['batch_no'] : false
                );

                self::commit_item_transaction((object) [
                    'item_id' => $item->item['id'],
                    'currency_id' => Currency::where('is_default', 1)->first()->id,
                    's_amount' => self::exchange_amount_to_currency($request->currency, ($quantity) * $price),
                    's_quantity' => ($quantity),
                    'profit_amount' => self::exchange_amount_to_currency($request->currency, $item->profit),
                    'date' => date('Y-m-d', strtotime('today'))
                ]);
            }
        }

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['CustomerAccount'](),
            $request->currency,
            $request->customer['id'],
            $request->total_amount - $request->discount_amount,
            'customer_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['CustomerLedger'](),
            $request->customer['id'],
            'customer_id',
            $request->currency,
            null,
            'ITEM-INTERNAL-SALE',
            $balance,
            $request->total_amount - $request->discount_amount,
            0,
            $request->remarks,
            false,
            $system_info->sale_no,
            (object) [
                'key' => 'created_at',
                'value' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
            ]
        );
        ++$system_info->sale_no;
        $system_info->save();

        if ($request->VisitorPartition['visitor']) {
            $balance = self::update_account_balance(
                new AccountsActions::$modelNameResolver['CommissionerAccount'](),
                $request->currency,
                $request->VisitorPartition['visitor'],
                $request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount'],
                'commissioner_id',
                false
            );
            self::create_new_statement(
                new AccountsActions::$modelNameResolver['CommissionerLedger'](),
                $request->VisitorPartition['visitor'],
                'commissioner_id',
                $request->currency,
                null,
                'ITEM-PURCHASE-COMMISSION',
                $balance,
                0,
                $request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount'],
                'د (' . $request->bill_no . ') بیل نمبر د فروش څخه ' . ($request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount']) . ' ' . Currency::where('id', $request->currency)->first()->name . ' د کمیشن بردګي سوي',
                false,
                null,
                (object) [
                    'key' => 'created_at',
                    'value' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
                ]
            );
        }

        UniversalTransactionEvent::dispatch((object) [
            'total_amount' => $request->total_amount,
            'discount_amount' => 0,
            'discount' => $request->discount_amount,
            'discount_type' => (bool) false,
            'refund' => 0,
            'profit' => $total_profit,
            'expense' => $request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount'],
            'department' => 'ITEM-SALE',
            'type' => 'income',
            'currency' => $request->currency
        ]);


        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-INTERNAL-SALE-CREATED',
            'Bill NO = ' . $sale->bill_no
        );
        return [$system_info, $sale->id];
    }
    public static function store_from_export_internal_sale(Request $request)
    {
        $request->validate([

            'customer' => 'required|array',
            'currency' => 'required|numeric',
            'bill_no' => 'required|numeric',
            'Items' => 'required|array',
            'date' => 'required|date',
            'export_id' => 'required|min:1|numeric',
        ]);

        DB::beginTransaction();
        $system_info = SystemInfo::find(1);

        $sale = new Sale();
        $sale->customer_id = $request->customer['id'];
        $sale->currency_id = $request->currency;
        $sale->remarks = $request->remarks;
        $sale->created_user_id = auth()->id();
        $sale->total_amount = $request->total_amount;
        $sale->total_expense = $request->total_expense;
        $sale->discount_amount = $request->discount_amount;
        $sale->bill_no = $system_info->sale_no;
        $sale->is_external = 0;
        if ($request->VisitorPartition['visitor'])
            $sale->commissioner_id = $request->VisitorPartition['visitor'];
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();

        ItemExport::whereId($request->export_id)
            ->update([
                'status' => 2
            ]);

        $total_quantity = 0;
        $total_profit = 0;

        $sale_id = DB::table('sales')->max('id');
        foreach ($request->Items as $item) {

            $details = new SaleDetails();
            $details->item_id = $item['item']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->quantity = $item['quantity'];
            $details->price = $item['price'];
            $details->profit = $item['profit'];
            $details->remarks = $item['remarks'];
            $details->discount = $item['discount'] ?? 0;
            $details->sale_id = $sale_id;
            $details->save();

            $total_profit += floatval($item['profit']);

            $item = (object) $item;

            $total_quantity += $item->quantity;

            $units = collect($item->item['units']);
            $cunit = $units->where('unit_id', $item->unit['id'])->first();
            $quantity = ($item->item['unit_id'] == $item->unit['id']
                ? $item->quantity
                : ($item->quantity / $cunit->quantity) * $cunit->equivalent
            );

            $price = ($item->item['unit_id'] == $item->unit['id']
                ? $item->price
                : ($item->price / $cunit->quantity) * $cunit->equivalent
            );

            self::commit_item_transaction((object) [
                'item_id' => $item->item['id'],
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                's_amount' => (self::exchange_amount_to_currency($request->currency, $quantity) * $price),
                's_quantity' => ($quantity),
                'profit_amount' => self::exchange_amount_to_currency($request->currency, $item->profit),
                'date' => date('Y-m-d', strtotime('today'))
            ]);

        }

        UniversalTransactionEvent::dispatch((object) [
            'total_amount' => $request->total_amount,
            'discount_amount' => 0,
            'discount' => $request->discount_amount,
            'discount_type' => (bool) false,
            'refund' => 0,
            'profit' => $total_profit,
            'expense' => ($request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount']) + $request->total_expense,
            'department' => 'ITEM-SALE',
            'type' => 'income',
            'currency' => $request->currency
        ]);

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['CustomerAccount'](),
            $request->currency,
            $request->customer['id'],
            $request->total_amount - $request->discount_amount,
            'customer_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['CustomerLedger'](),
            $request->customer['id'],
            'customer_id',
            $request->currency,
            null,
            'ITEM-INTERNAL-SALE',
            $balance,
            $request->total_amount - $request->discount_amount,
            0,
            '',
            false,
            $system_info->sale_no
        );
        ++$system_info->sale_no;
        $system_info->save();

        if ($request->VisitorPartition['visitor']) {
            $balance = self::update_account_balance(
                new AccountsActions::$modelNameResolver['CommissionerAccount'](),
                $request->currency,
                $request->VisitorPartition['visitor'],
                $request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount'],
                'commissioner_id',
                false
            );
            self::create_new_statement(
                new AccountsActions::$modelNameResolver['CommissionerLedger'](),
                $request->VisitorPartition['visitor'],
                'commissioner_id',
                $request->currency,
                null,
                'ITEM-PURCHASE-COMMISSION',
                $balance,
                0,
                $request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount'],
                'د (' . $request->bill_no . ') بیل نمبر د فروش څخه ' . ($request->VisitorPartition['is_on_quantity'] == 'true' ? floatval($request->VisitorPartition['amount']) * $total_quantity : $request->VisitorPartition['amount']) . ' ' . Currency::where('id', $request->currency)->first()->name . ' د کمیشن بردګي سوي',
                false,
            );
        }


        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-INTERNAL-SALE-CREATED',
            'Bill NO = ' . $sale->bill_no
        );
        return $system_info;
    }
    public static function update_internal_sale(Request $request)
    {
        $request->validate([
            'customer' => 'required|array',
            'currency' => 'required|numeric',
            'bill_no' => 'required|numeric',
            'Items' => 'required|array',
            'date' => 'required|date'
        ]);

        DB::beginTransaction();
        $system_info = SystemInfo::find(1);

        $sale = Sale::find($request->sale_id);

        $sale_id = $request->sale_id;
        $total_profit = 0;

        foreach ($request->Items as $item) {
            $item = (object) $item;

            $details = $item->is_update ? SaleDetails::find($item->id) : new SaleDetails();

            $units = collect($item->item['units']);
            $cunit = $units->where('unit_id', $item->unit['id'])->first();
            $quantity = ($item->item['unit_id'] == $item->unit['id']
                ? $item->quantity
                : ($item->quantity / $cunit->quantity) * $cunit->equivalent
            );

            $price = ($item->item['unit_id'] == $item->unit['id']
                ? $item->price
                : ($item->price / $cunit->quantity) * $cunit->equivalent
            );
            ;

            self::commit_item_transaction((object) [
                'item_id' => $item->item['id'],
                'currency_id' => Currency::where('is_default', 1)->first()->id,
                's_amount' => self::exchange_amount_to_currency($request->currency, $item->is_update ? (($details->quantity * $details->price) - ($quantity * $price) <= 0 ? ($quantity * $price) - ($details->quantity * $details->price) : 0) : ($quantity * $price)),
                's_quantity' => $item->is_update ? ($details->quantity - $quantity <= 0 ? $quantity - $details->quantity : 0) : $quantity,
                's_r_quantity' => $item->is_update ? ($details->quantity - $quantity >= 0 ? $details->quantity - $quantity : 0) : 0,
                's_r_amount' => self::exchange_amount_to_currency($request->currency, $item->is_update ? (($details->quantity * $details->price) - ($quantity * $price) >= 0 ? ($details->quantity * $details->price) - ($quantity * $price) : 0) : 0),
                'profit_amount' => self::exchange_amount_to_currency($request->currency, $item->is_update ? $item->profit - $details->profit : $item->profit),
                'date' => date('Y-m-d', strtotime('today'))
            ]);

            $quantity = $quantity - ($details->quantity ?? 0);
            if (
                self::check_availability(
                    $item->stock['id'],
                    $item->item['id'],
                    (float) $quantity - ($details->quantity ?? 0),
                    true,
                    $item->batch_item && !empty($item->batch_item) ? $item->batch_item['batch_no'] : false
                )
            ) {
                return response()->json([
                    'message' => 'نوموړي تعداد د پیکونو زیات دي د ګدام تر موجودي'
                ], 412);
            } else {

                self::update_item_inventory(
                    $item->stock['id'],
                    $item->item['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    true,
                    [],
                    $item->batch_item && !empty($item->batch_item) ? $item->batch_item['batch_no'] : false
                );

            }

            $details->item_id = $item->item['id'];
            $details->stock_id = $item->stock['id'];
            $details->unit_id = $item->unit['id'];
            $details->quantity = $item->quantity;
            $details->price = $item->price;
            $details->discount = $item->discount ?? 0;
            $details->remarks = $item->remarks;
            $details->profit = $item->profit;
            $details->batch_no = $item->batch_item && !empty($item->batch_item) ? $item->batch_item['batch_no'] : null;
            $total_profit += $item->profit - $item->discount;
            $details->sale_id = $sale_id;
            $details->save();

        }

        UniversalTransactionEvent::dispatch((object) [
            'total_amount' => $request->total_amount - $sale->total_amount >= 0 ? $request->total_amount - $sale->total_amount : 0,
            'discount_amount' => 0,
            'discount' => ($request->discount_amount * $request->total_amount / 100) - $sale->discount_amount,
            'discount_type' => (bool) false,
            'refund' => $sale->total_amount - $request->total_amount >= 0 ? $sale->total_amount - $request->total_amount : 0,
            'profit' => $sale->profit_amount - $request->profit_amount,
            'expense' => 0,
            'department' => 'ITEM-SALE',
            'type' => 'income',
            'currency' => $request->currency
        ]);


        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['CustomerAccount'](),
            $request->currency,
            $request->customer['id'],
            ($request->total_amount - $sale->total_amount) - ($request->discount_amount - $sale->discount_amount),
            'customer_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['CustomerLedger'](),
            $request->customer['id'],
            'customer_id',
            $request->currency,
            null,
            'ITEM-INTERNAL-SALE',
            $balance,
            ($request->total_amount - $sale->total_amount) - ($request->discount_amount - $sale->discount_amount),
            0,
            $request->remarks,
            false,
            $request->bill_no,
            (object) [
                'key' => 'created_at',
                'value' => Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime()
            ]
        );

        $sale->remarks = $request->remarks;
        $sale->total_amount = $request->total_amount;
        $sale->discount_amount = $request->discount_amount;
        $sale->profit_amount = $request->profit_amount;
        $sale->remaining_amount = $request->total_amount - $request->discount_amount;
        $sale->created_user_id = auth()->id();
        $sale->is_external = 0;
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();



        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-INTERNAL-SALE-CREATED',
            'Bill NO = ' . $sale->bill_no
        );

        return [$system_info, $sale->id];

    }
    public static function store_new_item_wastage(Request $request)
    {
        $request->validate([
            'item' => 'required|array',
            'stock' => 'required|array',
            'quantity' => 'required|numeric',
        ]);
        if (
            self::check_availability(
                $request->stock['id'],
                $request->item['id'],
                $request->quantity,
                true
            )
        ) {
            return response()->json([
                'message' => 'تعداد باید د کدام د موجودي سره مساوي یا کوچني وي'
            ], 412);
        }
        DB::beginTransaction();

        $inventory = self::update_item_inventory(
            $request->stock['id'],
            $request->item['id'],
            $request->quantity,
            0,
            0,
            true
        );

        self::commit_item_transaction((object) [
            'item_id' => $request->item['id'],
            'currency_id' => Currency::where('is_default', 1)->first()->id,
            'wa_amount' => ($request->quantity) * $inventory->price,
            'wa_quantity' => ($request->quantity),
            'date' => date('Y-m-d', strtotime('today'))
        ]);

        $wastage = new ItemWastage();
        $wastage->item_id = $request->item['id'];
        $wastage->stock_id = $request->stock['id'];
        $wastage->quantity = $request->quantity;
        $wastage->price = $inventory->price;
        $wastage->currency_id = Currency::where('is_default', 1)->first()->id;
        $wastage->remarks = $request->remarks;
        $wastage->created_user_id = auth()->id();
        $wastage->save();

        if ($request->is_expense) {
            UniversalTransactionEvent::dispatch((object) [
                'total_amount' => ($request->quantity) * $inventory->price,
                'discount_amount' => 0,
                'discount' => 0,
                'discount_type' => (bool) false,
                'refund' => 0,
                'profit' => 0,
                'expense' => 0,
                'department' => 'ITEM-WASTAGES',
                'type' => 'expense',
                'currency' => Currency::where('is_default', 1)->first()->id
            ]);
        }

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-WASTEGED-CREATED',
            'item = ' . $request->item['name'] . '  from stock = ' . $request->stock['name']
        );

        return StockReports::get_item_wastages((object) [
            'items' => [],
            'start_date' => false,
            'end_date' => false
        ]);
    }

    public static function export_new_package(CreateExportRequest $request): mixed
    {
        DB::beginTransaction();

        try {

            $export = new ItemExport();
            $export->setData($request)->save();

            $export_id = $export->getConnection()->getPdo()->lastInsertId();

            foreach ($request->ExportItems as $item) {

                (new ItemExportDetails())->setData((object) $item, (int) $export_id)->save();

                $item = (object) $item;

                $units = collect($item->item['units']);
                $cunit = $units->where('unit_id', $item->unit['id'])->first();
                $quantity = ($item->item['unit_id'] == $item->unit['id']
                    ? $item->quantity
                    : ($item->quantity / $cunit->quantity) * $cunit->equivalent
                );

                if (
                    self::check_availability(
                        $item->stock['id'],
                        $item->item['id'],
                        (float) $quantity,
                        true
                    )
                ) {
                    return response()->json([
                        'message' => 'نوموړي تعداد د پیکونو زیات دي د ګدام تر موجودي'
                    ], 412);
                } else {

                    self::update_item_inventory(
                        $item->stock['id'],
                        $item->item['id'],
                        $quantity,
                        0,
                        0,
                        true
                    );
                }

            }


        } catch (\Exception $th) {
            DB::rollback();

            throw $th;
        }

        DB::commit();

        return true;
    }

    public static function add_external_expense_to_export(Request $request)
    {
        DB::beginTransaction();

        $expense = new ItemExportExpenses();
        $expense->currency_id = $request->currency['currency_id'];
        $expense->expense_id = $request->expense['id'];
        $expense->amount = $request->amount;
        $expense->item_export_id = $request->id;
        $expense->save();

        DB::commit();

        return StockReports::get_exported_item_report((object) []);
    }

    public static function confirm_exporting(Request $request): mixed
    {

        ItemExport::whereId($request->id)
            ->update([
                'status' => 1
            ]);

        return StockReports::get_exported_item_report((object) []);
    }
    public static function update_item_price(Request $request): mixed
    {

        $inventory = Inventory::find($request->item['id']);
        $inventory->final_price = $request->item['final_price'];
        $inventory->price = $request->item['price'];
        $inventory->total_amount = $inventory->quantity * $request->item['price'];
        $inventory->save();


        return StockReports::get_stock_inventory((object) ['id' => $inventory->stock_id]);
    }

    public static function update_item_inventory_qty(Request $request): mixed
    {

        $inventory = Inventory::find($request->item['id']);
        $inventory->quantity = $request->item['quantity'];
        $inventory->total_amount = $inventory->quantity * $request->item['price'];
        $inventory->save();


        return StockReports::get_stock_inventory((object) ['id' => $inventory->stock_id]);
    }
    public static function create_new_purchase_order(Request $request): mixed
    {

        DB::beginTransaction();

        (new PurchaseOrders())->setData((object) [
            'supplier' => $request->supplier['id'],
            'item' => $request->item['id'],
            'stock' => $request->stock['id'],
            'unit' => $request->unit['id'],
            'quantity' => $request->quantity,
            'price' => $request->price,
            'remarks' => $request->remarks,
            'bill_no' => $request->bill_no,
        ])->save();
        $units = collect($request->item['units']);
        $cunit = $units->where('unit_id', $request->unit['id'])->first();
        $quantity = ($request->item['unit_id'] == $request->unit['id']
            ? $request->quantity
            : ($request->quantity / $cunit['quantity']) * $cunit['equivalent']
        );

        if (
            self::is_in_stock_exist(
                $request->stock['id'],
                $request->item['id'],
            )
        ) {
            $inventory = self::update_item_inventory(
                $request->stock['id'],
                $request->item['id'],
                0,
                0,
                0,
                false,
                (object) [
                    0 => (object) [
                        'key' => 'pending_quantity',
                        'value' => $quantity
                    ],
                    'is_deduction' => false
                ]
            );
        } else {
            $inventory = self::create_inventory(
                $request->stock['id'],
                $request->item['id'],
                0,
                0,
                0,
                null,
                (object) [
                    0 => (object) [
                        'key' => 'pending_quantity',
                        "value" => $quantity
                    ]
                ]
            );
        }

        DB::commit();

        return true;
    }
    public static function update_purchase_order_purchase_quantity(Request $request): mixed
    {
        DB::transaction(function () use ($request) {

            $calcQty = function ($qty) use ($request): float {
                if (count($request->item['units']) == 0) {
                    return (float) $qty;
                }
                $units = collect($request->item['units']);
                $cunit = $units->where('unit_id', $request->unit['id'])->first();
                return (float) ($request->item['unit_id'] == $request->unit['id']
                    ? $qty
                    : ($qty / $cunit['quantity']) * $cunit['equivalent']
                );
            };

            $order = PurchaseOrders::find($request->id);

            self::update_item_inventory(
                $request->stock['id'],
                $request->item['id'],
                0,
                0,
                0,
                false,
                (object) [
                    0 => (object) [
                        'key' => 'pending_quantity',
                        'value' => ($calcQty($order->order_quantity) - $calcQty($order->purchase_quantity)) + ($calcQty($request->purchase_quantity - $calcQty($request->order_quantity)))
                    ],
                    'is_deduction' => true
                ]
            );

            $order->purchase_quantity = $request->purchase_quantity;
            $order->save();




        });

        return true;
    }

    public static function create_new_sale_refunds(Request $request): mixed
    {
        DB::beginTransaction();

        foreach ($request->items as $item) {
            $item = (object) $item;
            $sale_details = SaleDetails::find($item->id);
            $sale_details->return_quantity += $item->r_quantity;
            $sale_details->save();

            $return_item = new ReturnedSaleItems();
            $return_item->remarks = $item->r_remarks;
            $return_item->quantity = $item->r_quantity;
            $return_item->price = $item->r_price;
            $return_item->created_user_id = auth()->user()->id;
            $return_item->sale_details_id = $sale_details->id;
            $return_item->item_id = $sale_details->item_id;
            $return_item->unit_id = $sale_details->unit_id;
            $return_item->stock_id = $sale_details->stock_id;
            $return_item->save();

            self::update_item_inventory(
                $sale_details->stock_id,
                $sale_details->item_id,
                $item->r_quantity,
                0,
                0,
                true
            );

            UniversalTransactionEvent::dispatch((object) [
                'total_amount' => 0,
                'discount_amount' => 0,
                'discount' => 0,
                'discount_type' => (bool) false,
                'refund' => $item->r_quantity * $item->r_price,
                'profit' => 0,
                'expense' => 0,
                'department' => 'ITEM-SALE',
                'type' => 'income',
                'currency' => $item->currency
            ]);

            $balance = self::update_account_balance(
                new AccountsActions::$modelNameResolver['CustomerAccount'](),
                $item->currency,
                $item->customer_id,
                ($item->r_quantity * $item->r_price),
                'customer_id',
                false
            );

            self::create_new_statement(
                new AccountsActions::$modelNameResolver['CustomerLedger'](),
                $item->customer_id,
                'customer_id',
                $item->currency,
                null,
                'ITEM-SALE-RETURN',
                $balance,
                $item->r_quantity * $item->r_price,
                0,
                '',
                false,
                $item->bill_no
            );
        }


        DB::commit();

        return response()->json(['true'], 200);
    }
}
