<?php

namespace App\Http\Controllers\Api\v1;

use App\Events\OnUserAction;
use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Commissioner;
use App\Models\Consignee;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\ExpenseIncomeCode;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemExpense;
use App\Models\ItemIngredient;
use App\Models\ItemPick;
use App\Models\ItemUnitMeasurement;
use App\Models\ShareHolder;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Till;
use App\Models\Unit;
use App\Models\User;

class ActivisionController extends Controller
{
    protected $classes = [
        'User' => User::class,
        'Currency' => Currency::class,
        'Code' => ExpenseIncomeCode::class,
        'Item' => Item::class,
        'ItemCategory' => ItemCategory::class,
        'Stock' => Stock::class,
        'Customer' => Customer::class,
        'Consignee' => Consignee::class,
        'Supplier' => Supplier::class,
        'ShareHolder' => ShareHolder::class,
        'Employee' => Employee::class,
        'Commissioner' => Commissioner::class,
        'Bank' => Bank::class,
        'Till' => Till::class,
        'Unit' => Unit::class,
        'ItemPick' => ItemPick::class,
        'ItemUnitMeasurement' => ItemUnitMeasurement::class,
        'ItemIngredient' => ItemIngredient::class,
        'ItemExpense' => ItemExpense::class
    ];
    public function Activission(string $resource)
    {

        $resource = json_decode(base64_decode($resource));
        $this->classes[$resource->model]::where('id', $resource->id)
            ->update([
                'status' => !$resource->status
            ]);
        OnUserAction::dispatch(
            auth()->id(),
            $resource->model . '-' . ($resource->status ? 'DEACTIVITED' : 'ACTIVITED'),
            ''
        );
        return true;
    }


}
