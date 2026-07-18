<?php

namespace App\Http\Requests\Api\Checkout;

use App\Models\Customer;
use App\Models\DocumentSeries;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $customer = $this->input('customer');

        if (is_array($customer)) {
            $customer = [
                'document_type' => Str::upper(
                    trim((string) ($customer['document_type'] ?? Customer::DOCUMENT_NONE)),
                ),
                'document_number' => $this->nullableValue($customer['document_number'] ?? null),
                'name' => trim((string) ($customer['name'] ?? '')),
                'trade_name' => $this->nullableValue($customer['trade_name'] ?? null),
                'address' => $this->nullableValue($customer['address'] ?? null),
                'phone' => $this->nullableValue($customer['phone'] ?? null),
                'email' => $this->nullableValue($customer['email'] ?? null),
            ];
        }

        $payments = collect($this->input('payments', []))
            ->map(function (mixed $payment): mixed {
                if (!is_array($payment)) {
                    return $payment;
                }

                return [
                    ...$payment,
                    'payment_method_id' => isset($payment['payment_method_id'])
                        ? (int) $payment['payment_method_id']
                        : null,
                    'amount' => isset($payment['amount'])
                        ? (float) $payment['amount']
                        : null,
                    'received_amount' => isset($payment['received_amount'])
                        ? (float) $payment['received_amount']
                        : null,
                    'reference' => $this->nullableValue($payment['reference'] ?? null),
                ];
            })
            ->all();

        $this->merge([
            'cash_session_id' => $this->integer('cash_session_id'),
            'document_type' => Str::upper(
                trim((string) $this->input('document_type')),
            ),
            'customer_id' => $this->filled('customer_id')
                ? $this->integer('customer_id')
                : null,
            'customer' => $customer,
            'payments' => $payments,
        ]);
    }

    public function rules(): array
    {
        return [
            'cash_session_id' => [
                'required',
                'integer',
                'exists:cash_sessions,id',
            ],
            'document_type' => [
                'required',
                Rule::in(DocumentSeries::documentTypes()),
            ],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer' => ['nullable', 'array'],
            'customer.document_type' => [
                'nullable',
                Rule::in(Customer::documentTypes()),
            ],
            'customer.document_number' => ['nullable', 'string', 'max:20'],
            'customer.name' => ['nullable', 'string', 'max:180'],
            'customer.trade_name' => ['nullable', 'string', 'max:180'],
            'customer.address' => ['nullable', 'string', 'max:300'],
            'customer.phone' => ['nullable', 'string', 'max:30'],
            'customer.email' => ['nullable', 'email', 'max:180'],

            'payments' => ['required', 'array', 'min:1', 'max:10'],
            'payments.*.payment_method_id' => [
                'required',
                'integer',
                'exists:payment_methods,id',
            ],
            'payments.*.amount' => ['required', 'numeric', 'gt:0'],
            'payments.*.received_amount' => ['nullable', 'numeric', 'gt:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $type = $this->input('document_type');
                $customerId = $this->input('customer_id');
                $customer = $this->input('customer');

                if ($type === DocumentSeries::TYPE_TICKET) {
                    return;
                }

                if (!$customerId && !is_array($customer)) {
                    $validator->errors()->add(
                        'customer',
                        'Para una boleta o factura debes seleccionar o registrar un cliente.',
                    );

                    return;
                }

                if (!is_array($customer)) {
                    return;
                }

                $documentType = $customer['document_type'] ?? null;
                $documentNumber = preg_replace(
                    '/\D+/',
                    '',
                    (string) ($customer['document_number'] ?? ''),
                );
                $name = trim((string) ($customer['name'] ?? ''));

                if ($name === '') {
                    $validator->errors()->add(
                        'customer.name',
                        'Ingresa el nombre o razón social del cliente.',
                    );
                }

                if ($type === DocumentSeries::TYPE_BOLETA) {
                    if (!in_array(
                        $documentType,
                        [Customer::DOCUMENT_DNI, Customer::DOCUMENT_CE, Customer::DOCUMENT_PASSPORT],
                        true,
                    )) {
                        $validator->errors()->add(
                            'customer.document_type',
                            'Para una boleta selecciona DNI, CE o pasaporte.',
                        );
                    }

                    if ($documentType === Customer::DOCUMENT_DNI && strlen($documentNumber) !== 8) {
                        $validator->errors()->add(
                            'customer.document_number',
                            'El DNI debe tener 8 dígitos.',
                        );
                    }
                }

                if ($type === DocumentSeries::TYPE_FACTURA) {
                    if ($documentType !== Customer::DOCUMENT_RUC) {
                        $validator->errors()->add(
                            'customer.document_type',
                            'Para una factura el tipo de documento debe ser RUC.',
                        );
                    }

                    if (strlen($documentNumber) !== 11) {
                        $validator->errors()->add(
                            'customer.document_number',
                            'El RUC debe tener 11 dígitos.',
                        );
                    }

                    if (trim((string) ($customer['address'] ?? '')) === '') {
                        $validator->errors()->add(
                            'customer.address',
                            'Para una factura ingresa la dirección fiscal.',
                        );
                    }
                }
            },
        ];
    }

    private function nullableValue(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized !== '' ? $normalized : null;
    }
}
