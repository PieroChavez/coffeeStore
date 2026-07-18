<?php

namespace App\Http\Requests\Api\Branch;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('code')) {
            $data['code'] = Str::upper(
                trim((string) $this->input('code')),
            );
        }

        if ($this->has('name')) {
            $data['name'] = trim(
                (string) $this->input('name'),
            );
        }

        foreach ([
            'legal_name',
            'ruc',
            'phone',
            'address',
            'district',
            'province',
            'department',
        ] as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->nullableString($field);
            }
        }

        if ($this->has('email')) {
            $email = $this->nullableString('email');

            $data['email'] = $email !== null
                ? Str::lower($email)
                : null;
        }

        if ($this->has('timezone')) {
            $data['timezone'] = trim(
                (string) $this->input('timezone'),
            );
        }

        if ($this->has('currency_code')) {
            $data['currency_code'] = Str::upper(
                trim((string) $this->input('currency_code')),
            );
        }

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
        $routeBranch = $this->route('branch');

        $branchId = $routeBranch instanceof Branch
            ? $routeBranch->getKey()
            : $routeBranch;

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('branches', 'code')
                    ->ignore($branchId),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:120',
            ],

            'legal_name' => [
                'sometimes',
                'nullable',
                'string',
                'max:180',
            ],

            'ruc' => [
                'sometimes',
                'nullable',
                'string',
                'regex:/^\d{11}$/',
                Rule::unique('branches', 'ruc')
                    ->ignore($branchId),
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],

            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
            ],

            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'district' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'province' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'department' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'timezone' => [
                'sometimes',
                'required',
                'string',
                'timezone',
                'max:50',
            ],

            'currency_code' => [
                'sometimes',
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