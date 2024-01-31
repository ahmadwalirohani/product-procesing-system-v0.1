<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateJournalEntryRequest extends FormRequest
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
            'credit_type' => 'required|array',
            'debit_type' => 'required|array',
            'credit_account' => 'required|array',
            'debit_account' => 'required|array',
            'amount' => 'required|min:1|numeric',
            'exchange_rate' => 'numeric',
            'exchanged_amount' => 'numeric'
        ];
    }
}
