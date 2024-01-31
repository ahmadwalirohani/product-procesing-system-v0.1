<?php

namespace App\Http\Requests;

use App\Models\Consignee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateAccountRequest extends FormRequest
{
    protected static array $tableNameResolver = [
        "Supplier" => \App\Models\Supplier::class,
        "Customer" => \App\Models\Customer::class,
        "Commissioner" => \App\Models\Commissioner::class,
        "Consignee" => Consignee::class,
        "Employee" => \App\Models\Employee::class,
        "ShareHolder" => \App\Models\ShareHolder::class,
    ];
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required',
            'code' => [
                'required',
                'unique:' . self::$tableNameResolver[request()->input('type')] . ',code' . (request()->input('is_update') ? ',' . request()->input("id") . ',id' : ''),
            ],
            'address' => 'required',
            'Balancies' => 'required|array',
            'type' => [
                'required',
                Rule::in([
                    "Supplier",
                    "Customer",
                    "Commissioner",
                    "Consignee",
                    "Employee",
                    "ShareHolder"
                ])
            ]
        ];
    }
}
