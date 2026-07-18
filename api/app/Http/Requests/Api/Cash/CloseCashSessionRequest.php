<?php

namespace App\Http\Requests\Api\Cash;

use Illuminate\Foundation\Http\FormRequest;

class CloseCashSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'counted_amount' => (float) $this->input('counted_amount'),
        ]);
    }

    public function rules(): array
    {
        return [
            'counted_amount' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999.99',
            ],
        ];
    }
}
