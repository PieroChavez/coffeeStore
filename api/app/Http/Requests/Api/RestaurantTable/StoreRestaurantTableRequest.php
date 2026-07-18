<?php

namespace App\Http\Requests\Api\RestaurantTable;

use App\Models\RestaurantTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreRestaurantTableRequest extends FormRequest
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

            'shape' => Str::upper(
                trim(
                    (string) $this->input(
                        'shape',
                        RestaurantTable::SHAPE_SQUARE,
                    ),
                ),
            ),

            'capacity' => $this->integer(
                'capacity',
                4,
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
            'dining_room_id' => [
                'required',
                'integer',
                'exists:dining_rooms,id',
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',

                Rule::unique(
                    'restaurant_tables',
                    'code',
                )->where(
                    fn ($query) => $query->where(
                        'dining_room_id',
                        $this->integer('dining_room_id'),
                    ),
                ),
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'capacity' => [
                'required',
                'integer',
                'min:1',
                'max:30',
            ],

            'shape' => [
                'required',

                Rule::in([
                    RestaurantTable::SHAPE_SQUARE,
                    RestaurantTable::SHAPE_ROUND,
                    RestaurantTable::SHAPE_RECTANGULAR,
                ]),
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
            'dining_room_id.exists' => 'El salón seleccionado no existe.',
            'code.regex' => 'El código solo puede contener letras, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe una mesa con ese código en el salón.',
            'capacity.min' => 'La mesa debe admitir al menos una persona.',
            'capacity.max' => 'La capacidad máxima permitida es de 30 personas.',
            'shape.in' => 'La forma seleccionada no es válida.',
        ];
    }
}