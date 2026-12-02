<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => 'required|string',
            'cost' => 'required|numeric|min:0',
            'special_validity' => 'nullable|in:amount,date',
        ];

        if ($this->input('special_validity') === 'amount') {
            $rules['amount'] = 'required|integer|min:1';
        } elseif ($this->input('special_validity') === 'date') {
            $rules['valid_until'] = 'required|date_format:Y-m-d H:i';
        }

        return $rules;
    }
}
