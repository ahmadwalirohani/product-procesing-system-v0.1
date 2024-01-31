<?php

namespace App\Http\Controllers\Api\v1;

use App\Contracts\HandleRequest;
use App\Http\Controllers\Controller;
use App\Utils\ActionsRequestWrapper;
use App\Utils\ResourceRequestWrapper;
use Illuminate\Http\Request;

class GeneralController extends Controller implements HandleRequest
{
    public function handle_action_requests(Request $request)
    {
        $wrapper = new ActionsRequestWrapper([
            'SettingActions' => \App\Actions\SettingActions::class,
            'StockActions' => \App\Actions\StockActions::class,
            'AccountsActions' => \App\Actions\AccountsActions::class,
            'FianancialActions' => \App\Actions\FinancialActions::class,
        ], [
            'CreateUserRequest' => \App\Http\Requests\CreateUserRequest::class,
            'CreateCurrencyRequest' => \App\Http\Requests\CreateCurrencyRequest::class,
            'CreateEICodeRequest' => \App\Http\Requests\CreateEICodeRequest::class,
            'CreateItemRequest' => \App\Http\Requests\CreateItemRequest::class,
            'CreateStockRequest' => \App\Http\Requests\CreateStockRequest::class,
            'CreateAccountRequest' => \App\Http\Requests\CreateAccountRequest::class,
            'CreateBankRequest' => \App\Http\Requests\CreateBankRequest::class,
            'CreateLotRequest' => \App\Http\Requests\CreateLotRequest::class,
            'CreatePurchaseRequest' => \App\Http\Requests\CreatePurchaseRequest::class,
            'CreateJournalEntryRequest' => \App\Http\Requests\CreateJournalEntryRequest::class,
            'CreateProcessRequest' => \App\Http\Requests\CreateProcessRequest::class,
            'CreateExportRequest' => \App\Http\Requests\CreateExportRequest::class,
        ], $request);

        return $wrapper->handle($request);
    }

    public function handle_resource_requests(string $payload)
    {
        $wrapper = new ResourceRequestWrapper([
            'SettingReport' => \App\Reports\SettingReports::class,
            'StockReports' => \App\Reports\StockReports::class,
            'AccountsReports' => \App\Reports\AccountsReports::class,
            'FinancialReports' => \App\Reports\FinancialReports::class,
        ], (object) json_decode(urldecode(base64_decode($payload))));

        return $wrapper->handle();
    }
}
