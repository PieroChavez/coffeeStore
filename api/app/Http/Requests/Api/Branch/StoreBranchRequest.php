<?php

namespace App\Http\Requests\Api\Branch;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'code' => Str::upper(
                trim((string) $this->input('code')),
            ),

            'name' => trim(
                (string) $this->input('name'),
            ),

            'legal_name' => $this->nullableString('legal_name'),
            'ruc' => $this->nullableString('ruc'),
            'phone' => $this->nullableString('phone'),

            'email' => $this->nullableString('email') !== null
                ? Str::lower($this->nullableString('email'))
                : null,

            'address' => $this->nullableString('address'),
            'district' => $this->nullableString('district'),
            'province' => $this->nullableString('province'),
            'department' => $this->nullableString('department'),

            'timezone' => trim(
                (string) $this->input(
                    'timezone',
                    'America/Lima',
                ),
            ),

            'currency_code' => Str::upper(
                trim(
                    (string) $this->input(
                        'currency_code',
                        'PEN',
                    ),
                ),
            ),
        ];

        if ($this->has('is_main')) {
            $data['is_main'] = $this->boolean('is_main');
        }

        if ($this->has('is_active')) {
            $data['is_active'] = $this->boolean('is_active');
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                'unique:branches,code',
            ],

            'name' => [
                'required',
                'string',
                'max:120',
            ],

            'legal_name' => [
                'nullable',
                'string',
                'max:180',
            ],

            'ruc' => [
                'nullable',
                'string',
                'regex:/^\d{11}$/',
                'unique:branches,ruc',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'district' => [
                'nullable',
                'string',
                'max:100',
            ],

            'province' => [
                'nullable',
                'string',
                'max:100',
            ],

            'department' => [
                'nullable',
                'string',
                'max:100',
            ],

            'timezone' => [
                'required',
                'string',
                'timezone',
                'max:50',
            ],

            'currency_code' => [
                'required',
                'string',
                'alpha',
                'size:3',
            ],

            'is_main' => [
                'sometimes',
                'boolean',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'El código solo puede contener letras, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe una sucursal con ese código.',
            'ruc.regex' => 'El RUC debe contener exactamente 11 dígitos.',
            'ruc.unique' => 'Ya existe una sucursal con ese RUC.',
            'timezone.timezone' => 'La zona horaria ingresada no es válida.',
        ];
    }

    private function nullableString(string $key): ?string
    {
        $value = trim(
            (string) $this->input($key, ''),
        );

        return $value !== '' ? $value : null;
    }
}