<?php

namespace App\Http\Requests\Api\DiningRoom;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreDiningRoomRequest extends FormRequest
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

            'description' => $this->nullableString(
                'description',
            ),

            'sort_order' => $this->integer(
                'sort_order',
                0,
            ),
        ];

        if ($this->has('floor')) {
            $data['floor'] = $this->input('floor') === null
                || $this->input('floor') === ''
                    ? null
                    : $this->integer('floor');
        }

        if ($this->has('is_active')) {
            $data['is_active'] = $this->boolean(
                'is_active',
            );
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'branch_id' => [
                'required',
                'integer',
                'exists:branches,id',
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',

                Rule::unique(
                    'dining_rooms',
                    'code',
                )->where(
                    fn ($query) => $query->where(
                        'branch_id',
                        $this->integer('branch_id'),
                    ),
                ),
            ],

            'name' => [
                'required',
                'string',
                'max:120',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'floor' => [
                'nullable',
                'integer',
                'min:-10',
                'max:100',
            ],

            'sort_order' => [
                'required',
                'integer',
                'min:0',
                'max:9999',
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
            'branch_id.exists' => 'La sucursal seleccionada no existe.',
            'code.regex' => 'El código solo puede contener letras, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe un salón con ese código en la sucursal.',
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