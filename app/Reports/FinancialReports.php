<?php
namespace App\Reports;

use App\Http\Resources\GlobalModelResource;
use App\Models\Bank;
use App\Models\Till;
use Illuminate\Http\Resources\Json\JsonResource;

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
}