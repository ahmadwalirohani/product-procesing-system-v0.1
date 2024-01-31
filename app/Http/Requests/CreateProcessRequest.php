<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateProcessRequest extends FormRequest
{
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
            'expenses' => 'array',
            'items' => 'required|array',
            'total_package_cost' => 'required|min:1|numeric',
            'item' => 'required|array',
            'raw_stock' => 'required|array',
            'processed_quantity' => 'required|numeric|min:1',
            'unit' => 'required|array',
            'process_id' => "required|unique:item_processings,process_id"
        ];
    }
}
