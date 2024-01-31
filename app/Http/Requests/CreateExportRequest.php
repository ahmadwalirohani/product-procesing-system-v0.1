<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateExportRequest extends FormRequest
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
            'ExportItems' => 'required|array',
            'customer' => 'required|int|min:1',
            'export_no' => 'required|unique:item_exports,export_no',
            'date' => 'required|date',
            'branch' => 'required|string',
        ];
    }
}
