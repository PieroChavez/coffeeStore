<?php

namespace App\Http\Requests\Api\Cash;

use Illuminate\Foundation\Http\FormRequest;

class OpenCashSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cash_register_id' => $this->integer('cash_register_id'),
            'opening_amount' => (float) $this->input('opening_amount', 0),
        ]);
    }

    public function rules(): array
    {
        return [
            'cash_register_id' => [
                'required',
                'integer',
                'exists:cash_registers,id',
            ],
            'opening_amount' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ];
    }
}
