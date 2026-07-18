<?php

namespace App\Http\Requests\Api\DiningRoom;

use App\Models\DiningRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateDiningRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('branch_id')) {
            $data['branch_id'] = $this->integer(
                'branch_id',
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

        if ($this->has('description')) {
            $data['description'] = $this->nullableString(
                'description',
            );
        }

        if ($this->has('floor')) {
            $data['floor'] = $this->input('floor') === null
                || $this->input('floor') === ''
                    ? null
                    : $this->integer('floor');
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
        $routeRoom = $this->route('diningRoom');

        $room = $routeRoom instanceof DiningRoom
            ? $routeRoom
            : DiningRoom::query()->find($routeRoom);

        $roomId = $room?->getKey();

        $branchId = $this->has('branch_id')
            ? $this->integer('branch_id')
            : $room?->branch_id;

        return [
            'branch_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:branches,id',
            ],

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',

                Rule::unique(
                    'dining_rooms',
                    'code',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'branch_id',
                            $branchId,
                        ),
                    )
                    ->ignore($roomId),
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

            'floor' => [
                'sometimes',
                'nullable',
                'integer',
                'min:-10',
                'max:100',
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