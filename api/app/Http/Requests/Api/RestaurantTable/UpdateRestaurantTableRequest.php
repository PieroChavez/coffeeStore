<?php

namespace App\Http\Requests\Api\RestaurantTable;

use App\Models\RestaurantTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateRestaurantTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('dining_room_id')) {
            $data['dining_room_id'] = $this->integer(
                'dining_room_id',
            );
        }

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

        if ($this->has('capacity')) {
            $data['capacity'] = $this->integer(
                'capacity',
            );
        }

        if ($this->has('shape')) {
            $data['shape'] = Str::upper(
                trim((string) $this->input('shape')),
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
        $routeTable = $this->route('restaurantTable');

        $table = $routeTable instanceof RestaurantTable
            ? $routeTable
            : RestaurantTable::query()->find($routeTable);

        $tableId = $table?->getKey();

        $diningRoomId = $this->has('dining_room_id')
            ? $this->integer('dining_room_id')
            : $table?->dining_room_id;

        return [
            'dining_room_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:dining_rooms,id',
            ],

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',

                Rule::unique(
                    'restaurant_tables',
                    'code',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'dining_room_id',
                            $diningRoomId,
                        ),
                    )
                    ->ignore($tableId),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'capacity' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:30',
            ],

            'shape' => [
                'sometimes',
                'required',

                Rule::in([
                    RestaurantTable::SHAPE_SQUARE,
                    RestaurantTable::SHAPE_ROUND,
                    RestaurantTable::SHAPE_RECTANGULAR,
                ]),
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
            'dining_room_id.exists' => 'El salón seleccionado no existe.',
            'code.regex' => 'El código solo puede contener letras, números, guiones y guiones bajos.',
            'code.unique' => 'Ya existe una mesa con ese código en el salón.',
            'capacity.min' => 'La mesa debe admitir al menos una persona.',
            'capacity.max' => 'La capacidad máxima permitida es de 30 personas.',
            'shape.in' => 'La forma seleccionada no es válida.',
        ];
    }
}