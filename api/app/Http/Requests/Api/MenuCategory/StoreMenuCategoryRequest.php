<?php

namespace App\Http\Requests\Api\MenuCategory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreMenuCategoryRequest extends FormRequest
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

            'color' => Str::upper(
                trim(
                    (string) $this->input(
                        'color',
                        '#C81E1E',
                    ),
                ),
            ),

            'sort_order' => $this->integer(
                'sort_order',
                0,
            ),
        ];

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
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
                'unique:menu_categories,code',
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

            'color' => [
                'required',
                'string',
                'regex:/^#[0-9A-F]{6}$/',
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
            'code.regex' => 'El código solo puede contener letras, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe una categoría con ese código.',
            'color.regex' => 'El color debe tener un formato hexadecimal válido, por ejemplo #C81E1E.',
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