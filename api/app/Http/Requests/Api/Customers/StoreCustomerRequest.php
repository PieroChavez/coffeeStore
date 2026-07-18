<?php

namespace App\Http\Requests\Api\Customers;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'document_type' => Str::upper(
                trim((string) $this->input('document_type', Customer::DOCUMENT_NONE)),
            ),
            'document_number' => $this->nullableString('document_number'),
            'name' => trim((string) $this->input('name')),
            'trade_name' => $this->nullableString('trade_name'),
            'address' => $this->nullableString('address'),
            'phone' => $this->nullableString('phone'),
            'email' => $this->nullableString('email'),
            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : true,
        ]);
    }

    public function rules(): array
    {
        return [
            'document_type' => [
                'required',
                'string',
                Rule::in(Customer::documentTypes()),
            ],
            'document_number' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('document_type') !== Customer::DOCUMENT_NONE,
                ),
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers', 'document_number')
                    ->where(
                        fn ($query) => $query->where(
                            'document_type',
                            $this->input('document_type'),
                        ),
                    ),
            ],
            'name' => ['required', 'string', 'max:180'],
            'trade_name' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:300'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:180'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function nullableString(string $key): ?string
    {
        $value = trim((string) $this->input($key, ''));

        return $value !== '' ? $value : null;
    }
}
