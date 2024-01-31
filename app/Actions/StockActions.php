<?php
namespace App\Actions;

use App\Events\OnUserAction;
use App\Http\Requests\CreateExportRequest;
use App\Http\Requests\CreateItemRequest;
use App\Http\Requests\CreateLotRequest;
use App\Http\Requests\CreateProcessRequest;
use App\Http\Requests\CreatePurchaseRequest;
use App\Http\Requests\CreateStockRequest;
use App\Http\Resources\GlobalModelResource;
use App\Models\ContainerPartition;
use App\Models\Currency;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemExpense;
use App\Models\ItemExport;
use App\Models\ItemExportDetails;
use App\Models\ItemExportExpenses;
use App\Models\ItemIngredient;
use App\Models\ItemPackage;
use App\Models\ItemPackageDetails;
use App\Models\ItemProcessing;
use App\Models\ItemProcessingItems;
use App\Models\ItemProduction;
use App\Models\ItemProductionExpense;
use App\Models\ItemProductionIngredient;
use App\Models\ItemUnitMeasurement;
use App\Models\ItemWastage;
use App\Models\PickInventory;
use App\Models\Purchase;
use App\Models\PurchaseContainerDetials;
use App\Models\PurchaseContainerExpense;
use App\Models\PurchaseDetails;
use App\Models\Sale;
use App\Models\SaleDetails;
use App\Models\Stock;
use App\Models\SystemInfo;
use App\Reports\StockReports;
use App\Traits\HasBalance;
use App\Traits\HasInventory;
use App\Traits\HasLedger;
use ArrayObject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class StockActions
{
    use HasInventory, HasBalance, HasLedger;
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
        $item['is_' . $createItemRequest->category] = true;
        $item->created_user_id = auth()->id();
        $item->save();

        // $item_id = DB::table('items')->max('id');

        // foreach (Stock::when($createItemRequest->is_raw_item == 'raw-item', function ($query) {
        //     return $query->whereIn('type', ['raw-item', 'extra-item']);
        // })->when($createItemRequest->is_raw_item != 'raw-item', function ($query) {
        //     return $query->where('type', 'processed-item');
        // })->get() as $stock) {
        //     self::create_inventory(
        //         $stock->id,
        //         $item_id,
        //     );
        // }

        if ($createItemRequest->stock) {
            self::create_inventory(
                $createItemRequest->stock,
                $item->id,
                floatval($createItemRequest->quantity),
                $createItemRequest->float('price'),
                0
            );
        }

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-' . ($createItemRequest->is_update ? 'UPDATED' : 'CREATED'),
            $createItemRequest->name
        );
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
        $system_info = SystemInfo::find(1);
        $purchase = new Purchase();
        $purchase->currency_id = $request->currency;
        $purchase->supplier_id = $request->supplier['id'];
        $purchase->remarks = $request->remarks;
        $purchase->total_amount = $request->total_amount;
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
            $quantity = ($item['item']['unit_id'] == $item['unit']['id']
                ? $item['quantity']
                : ($item['quantity'] / $cunit['quantity']) * $cunit['equivalent']
            );
            $total_quantity += $quantity;
            $price = self::exchange_amount_to_currency(
                $request->currency,
                floatval($item['price'])
            );
            if (
                self::is_in_stock_exist(
                    $item['stock']['id'],
                    $item['item']['id'],
                )
            ) {
                self::update_item_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    false
                );
            } else {
                self::create_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    $price,
                );
            }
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

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-PURCHASE-CREATED',
            'bill No = ' . $request->bill_no
        );
        return $purchase_id;

    }

    public static function update_purchase(Request $request)
    {
        DB::beginTransaction();
        $system_info = SystemInfo::find(1);
        $purchase = Purchase::find($request->purchase_id);

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['SupplierAccount'](),
            $request->currency,
            $request->supplier['id'],
            $request->total_amount - $purchase->total_amount,
            'supplier_id',
            false
        );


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
            $request->bill_no
        );


        $purchase->currency_id = $request->currency;
        $purchase->remarks = $request->remarks;
        $purchase->total_amount = $request->total_amount;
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
            $quantity = $item['is_update'] ? $quantity - $details->quantity : $quantity;
            $price = self::exchange_amount_to_currency(
                $request->currency,
                floatval($item['price'])
            );

            if (
                self::is_in_stock_exist(
                    $item['stock']['id'],
                    $item['item']['id'],
                )
            ) {
                self::update_item_inventory(
                    $item['stock']['id'],
                    $item['item']['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    false
                );
            } else if (!$item['is_update']) {
                self::create_inventory(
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
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-PURCHASE-EDITED',
            'bill No = ' . $purchase->bill_no
        );
        return $purchase->id;
    }

    public static function create_new_item_lot(CreateLotRequest $request)
    {

        DB::beginTransaction();

        if (
            self::is_in_stock_exist(
                $request->pick_stock['id'],
                $request->item['id']
            )
        ) {
            self::update_item_inventory(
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
                ]
            );
        } else {
            self::create_inventory(
                $request->pick_stock['id'],
                $request->item['id'],
                floatval($request->product_quantity),
                $request->float('pe_price'),
                0,
                null,
                (object) [
                    (object) [
                        'key' => 'final_price',
                        'value' => ($request->float('pe_price') * $request->float('profit') / 100) + $request->float('pe_price'),
                    ]
                ]
            );
        }

        $production = new ItemProduction();
        $production->product_id = $request->item['id'];
        $production->stock_id = $request->pick_stock['id'];
        $production->product_quantity = $request->product_quantity;
        $production->pe_price = $request->pe_price;
        $production->profit = $request->profit;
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

        $raw_stock = Stock::where(['type' => 'raw-item', 'is_default' => 1])->first()->id;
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
            $price = $ingredient->price;
            if (
                self::check_availability(
                    $raw_stock,
                    $ingredient->item['id'],
                    (float) ($ingredient->is_on_p_d ? $quantity * $request->float('product_quantity') : $quantity),
                    true
                )
            ) {
                return response()->json([
                    'message' => 'نوموړي تعداد د پیکونو زیات دي د ګدام تر موجودي'
                ], 412);
            } else {

                self::update_item_inventory(
                    $raw_stock,
                    $ingredient->item['id'],
                    ($ingredient->is_on_p_d ? $quantity * $request->float('product_quantity') : $quantity),
                    0,
                    $price,
                    true
                );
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
        $price = $request->pe_price['total_amount'] / $request->pe_price['quantity'];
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
            self::update_item_inventory(
                $request->raw_stock['id'],
                $request->item['id'],
                ($quantity),
                0,
                $price,
                true
            );
        }


        $process = new ItemProcessing();
        $process->setData($request);
        $process->save();

        $pid = $process->getConnection()->getPdo()->lastInsertId();

        $semi_raw_stock = Stock::where(['type' => 'semi-raw-item', 'is_default' => 1])->first()->id;


        $wastage = new ItemWastage();
        $wastage->item_id = $request->item['id'];
        $wastage->stock_id = $request->raw_stock['id'];
        $wastage->quantity = $request->processed_quantity;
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

            $price = $item['price'];

            if (
                self::is_in_stock_exist(
                    $semi_raw_stock,
                    $item['item']['id'],
                )
            ) {
                self::update_item_inventory(
                    $semi_raw_stock,
                    $item['item']['id'],
                    $quantity,
                    ($quantity * $price),
                    $price,
                    false
                );
            } else {
                self::create_inventory(
                    $semi_raw_stock,
                    $item['item']['id'],
                    $quantity,
                    $price,
                );
            }
        }

        foreach ($request->expenses as $expense) {
            $expense = (object) $expense;
            $exp = new ItemProductionExpense();
            $exp->expense_id = $expense->expense['id'];
            $exp->currency_id = $expense->currency_id;
            $exp->amount = $expense->amount;
            $exp->item_processing_id = $pid;
            $exp->save();
        }



        DB::commit();

        return true;
    }

    public static function store_new_external_sale(Request $request)
    {
        $request->validate([
            'Lots' => 'required|array',
            'currency' => 'required|array',
            'bill_no' => 'required|numeric',
            'consignee' => 'required|array',
            'date' => 'required|date'
        ]);

        DB::beginTransaction();
        $system_info = SystemInfo::find(1);

        $sale = new Sale();
        $sale->consignee_id = $request->consignee['id'];
        $sale->currency_id = $request->currency['currency_id'];
        $sale->remarks = $request->remarks;
        $sale->created_user_id = auth()->id();
        $sale->total_amount = $request->total_amount;
        $sale->bill_no = $system_info->sale_no;
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();

        $sale_id = DB::table('sales')->max('id');
        foreach ($request->Lots as $lot) {
            $details = new SaleDetails();
            $details->item_id = $lot['item_id'];
            $details->lot_id = $lot['lot_id'];
            $details->item_package_id = $lot['package_id'];
            $details->profit = $lot['profit'];
            $details->quantity = $lot['quantity'];
            $details->price = $lot['price'];
            //$details->final_price = $lot->final_price;
            $details->sale_id = $sale_id;
            $details->save();

            $package = ItemPackage::find($lot['package_id']);
            $package->profit_amount += ((($lot['currency'][0]['amount'] / $lot['currency'][0]['rate']) / ($request->currency['amount'] / $request->currency['rate'])) * ($lot['profit'] * $lot['quantity']));
            $package->sold_amount += ((($lot['currency'][0]['amount'] / $lot['currency'][0]['rate']) / ($request->currency['amount'] / $request->currency['rate'])) * ($lot['price'] * $lot['quantity']));
            $package->save();

            $packageLot = ItemPackageDetails::find($lot['id']);
            $packageLot->sold_quantity += $lot['quantity'];
            $packageLot->profit += ((($lot['currency'][0]['amount'] / $lot['currency'][0]['rate']) / ($request->currency['amount'] / $request->currency['rate'])) * ($lot['profit']));
            $packageLot->sold_amount += ((($lot['currency'][0]['amount'] / $lot['currency'][0]['rate']) / ($request->currency['amount'] / $request->currency['rate'])) * ($lot['price'] * $lot['quantity']));
            $packageLot->save();

        }


        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['ConsigneeAccount'](),
            $request->currency['currency_id'],
            $request->consignee['id'],
            $request->total_amount,
            'consignee_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['ConsigneeLedger'](),
            $request->consignee['id'],
            'consignee_id',
            $request->currency['currency_id'],
            null,
            'ITEM-EXTERNAL-SALE',
            $balance,
            0,
            $request->total_amount,
            '',
            false,
            $system_info->sale_no
        );
        ++$system_info->sale_no;
        $system_info->save();

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-EXTERNAL-SALE-CREATED',
            'Bill NO = ' . $sale->bill_no
        );
        return [
            StockReports::get_container_lots_for_sale(),
            $system_info
        ];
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
        $sale->discount_amount = $request->discount_amount;
        $sale->bill_no = $system_info->sale_no;
        $sale->is_external = 0;
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();

        $total_quantity = 0;
        $sale_id = DB::table('sales')->max('id');
        foreach ($request->Items as $item) {

            $details = new SaleDetails();
            $details->item_id = $item['item']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->quantity = $item['quantity'];
            $details->price = $item['price'];
            $details->profit = $item['profit'] * $item['quantity'];
            $details->sale_id = $sale_id;
            $details->save();

            $item = (object) $item;

            $units = collect($item->item['units']);
            $cunit = $units->where('unit_id', $item->unit['id'])->first();
            $quantity = ($item->item['unit_id'] == $item->unit['id']
                ? $item->quantity
                : ($item->quantity / $cunit->quantity) * $cunit->equivalent
            );
            $total_quantity += $quantity;
            $price = $item->price;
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
                    $price,
                    true
                );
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
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();

        ItemExport::whereId($request->export_id)
            ->update([
                'status' => 2
            ]);

        $total_quantity = 0;
        $sale_id = DB::table('sales')->max('id');
        foreach ($request->Items as $item) {

            $details = new SaleDetails();
            $details->item_id = $item['item']['id'];
            $details->stock_id = $item['stock']['id'];
            $details->unit_id = $item['unit']['id'];
            $details->quantity = $item['quantity'];
            $details->price = $item['price'];
            $details->profit = $item['profit'];
            $details->sale_id = $sale_id;
            $details->save();

            $item = (object) $item;

            $units = collect($item->item['units']);
            $cunit = $units->where('unit_id', $item->unit['id'])->first();
            $quantity = ($item->item['unit_id'] == $item->unit['id']
                ? $item->quantity
                : ($item->quantity / $cunit->quantity) * $cunit->equivalent
            );
            $total_quantity += $item['quantity'];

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
        $sale->remarks = $request->remarks;
        $sale->total_amount = $request->total_amount;
        $sale->discount_amount = $request->discount_amount;
        $sale->created_user_id = auth()->id();

        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['CustomerAccount'](),
            $request->currency,
            $request->customer['id'],
            $request->total_amount - $sale->total_amount,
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
            $request->total_amount - $sale->total_amount,
            0,
            '',
            false,
            $request->bill_no
        );

        $sale->total_amount = $request->total_amount;
        $sale->is_external = 0;
        $sale->created_at = Carbon::createFromFormat('Y-m-d', $request->date)->toDateTime();
        $sale->save();

        $sale_id = $request->sale_id;
        foreach ($request->Items as $item) {
            $item = (object) $item;

            $details = $item->is_update ? SaleDetails::find($item->id) : new SaleDetails();

            $units = collect($item->item['units']);
            $cunit = $units->where('unit_id', $item->unit['id'])->first();
            $quantity = ($item->item['unit_id'] == $item->unit['id']
                ? $item->quantity
                : ($item->quantity / $cunit->quantity) * $cunit->equivalent
            );

            $quantity = $quantity - ($details->quantity ?? 0);
            $price = $item->price;
            if (
                self::check_availability(
                    $item->stock['id'],
                    $item->item['id'],
                    (float) $quantity - ($details->quantity ?? 0),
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
                    ($quantity * $price),
                    $price,
                    true
                );
            }
            $details->item_id = $item->item['id'];
            $details->stock_id = $item->stock['id'];
            $details->unit_id = $item->unit['id'];
            $details->quantity = $item->quantity;
            $details->price = $item->price;
            $details->profit = $item->profit * $item->quantity;
            $details->sale_id = $sale_id;
            $details->save();


        }

        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-INTERNAL-SALE-CREATED',
            'Bill NO = ' . $sale->bill_no
        );
        return $system_info;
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
        $wastage = new ItemWastage();
        $wastage->item_id = $request->item['id'];
        $wastage->stock_id = $request->stock['id'];
        $wastage->quantity = $request->quantity;
        $wastage->price = $inventory->price;
        $wastage->currency_id = Currency::where('is_default', 1)->first()->id;
        $wastage->remarks = $request->remarks;
        $wastage->created_user_id = auth()->id();
        $wastage->save();


        DB::commit();
        OnUserAction::dispatch(
            auth()->id(),
            'ITEM-WASTEGED-CREATED',
            'item = ' . $request->item['name'] . '  from stock = ' . $request->stock['name']
        );
        return StockReports::get_item_wastages((object) []);
    }

    public static function create_container_balance_partition(Request $request)
    {
        DB::beginTransaction();

        $partition = new ContainerPartition();
        $partition->created_user_id = auth()->id();
        $partition->amount = $request->float('amount');
        $partition->percent = $request->float('percent');
        $partition->base_amount = $request->float('base_amount');
        $partition->container_id = $request->integer('package_id');
        $partition->share_holder_id = $request->integer('share_holder');
        $partition->save();
        $package = ItemPackage::find($request->integer('package_id'));
        $balance = self::update_account_balance(
            new AccountsActions::$modelNameResolver['ShareHolderAccount'](),
            $package->currency_id,
            $request->integer('share_holder'),
            $request->float('amount'),
            'share_holder_id',
            false
        );

        self::create_new_statement(
            new AccountsActions::$modelNameResolver['ShareHolderLedger'](),
            $request->integer('share_holder'),
            'share_holder_id',
            $package->currency_id,
            null,
            'CONTAINER-PROFIT-PARTITION',
            $balance,
            0,
            $request->float('amount'),
            'د ' . $package->code . ' کود کانتینر  ' . $request->percent . '%' . ' د ګټي ویش د ' . $request->base_amount . ' د درکه څخه',
            false,
            null
        );
        DB::commit();
        return ContainerPartition::with('share_holder')->where('container_id', $request->integer('package_id'))
            ->get();
    }

    public static function add_purchase_to_container(Request $request)
    {
        DB::beginTransaction();

        foreach ($request->items as $item) {
            $item = (object) $item;
            $container_details = new PurchaseContainerDetials();
            $container_details->item_id = $item->item_id;
            $container_details->quantity = isset($item->quantity) ? $item->quantity : 0;
            $container_details->price = $item->price;
            $container_details->container_id = $request->container_id;
            $container_details->purchase_id = $item->purchase_id;
            $container_details->currency_id = $item->currency_id;
            $container_details->total_amount = $container_details->quantity * $item->price;
            $container_details->save();

            $purchase_details = PurchaseDetails::find($item->id);
            $purchase_details->processed_quantity += $item->quantity ?? 0;
            if ($purchase_details->processed_quantity > $purchase_details->quantity) {
                return response()->json(
                    (array) [
                        'message' => 'Something Went Wrong in Quantity'
                    ],
                    412
                );
            }
            $purchase_details->save();
        }

        DB::commit();

        return DB::table('purchase_details', 'pd')
            ->join('purchases', 'pd.purchase_id', 'purchases.id')
            ->join('currencies', 'purchases.currency_id', 'currencies.id')
            ->join('suppliers', 'purchases.supplier_id', 'suppliers.id')
            ->join('purchase_container_detials', 'purchases.id', 'purchase_container_detials.purchase_id')
            ->join('items', 'purchase_container_detials.item_id', 'items.id')
            ->where('purchase_container_detials.container_id', $request->container_id)
            ->select([
                'items.name as item',
                'items.unit',
                'purchase_container_detials.price',
                'purchase_container_detials.quantity',
                'pd.remarks',
                'purchase_container_detials.total_amount',
                'purchases.bill_no',
                'purchases.created_at',
                'purchases.currency_id',
                'purchases.id',
                'currencies.name as currency',
                'currencies.symbol as symbol',
                'suppliers.name as supplier',
            ])->get();
    }

    public static function add_lots_to_container(Request $request): JsonResource
    {
        DB::beginTransaction();
        foreach ($request->lots as $lot) {
            $lot = (object) $lot;
            $in_lot = PickInventory::find($lot->id);
            $in_lot->purchase_container_id = $request->container_id;
            $in_lot->save();
        }

        DB::commit();

        return new GlobalModelResource(
            PickInventory::with(['item', 'pick'])
                ->where('purchase_container_id', $request->container_id)
                ->get()
        );

    }

    public static function add_expense_to_container(Request $request)
    {
        $expense = new PurchaseContainerExpense();
        $expense->currency_id = $request->currency;
        $expense->purchase_container_id = $request->container_id;
        $expense->expense_code_id = $request->expense;
        $expense->amount = $request->amount;
        $expense->save();

        return 'success';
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

}
