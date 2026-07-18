<?php

namespace App\Http\Requests\Api\MenuCategory;

use App\Models\MenuCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMenuCategoryRequest extends FormRequest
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

        if ($this->has('description')) {
            $data['description'] = $this->nullableString(
                'description',
            );
        }

        if ($this->has('color')) {
            $data['color'] = Str::upper(
                trim((string) $this->input('color')),
            );
        }

        if ($this->has('sort_order')) {
            $data['sort_order'] = $this->integer(
                'sort_order',
            );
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
        $routeCategory = $this->route('menuCategory');

        $categoryId = $routeCategory instanceof MenuCategory
            ? $routeCategory->getKey()
            : $routeCategory;

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',

                Rule::unique(
                    'menu_categories',
                    'code',
                )->ignore($categoryId),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:120',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'color' => [
                'sometimes',
                'required',
                'string',
                'regex:/^#[0-9A-F]{6}$/',
            ],

            'sort_order' => [
                'sometimes',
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