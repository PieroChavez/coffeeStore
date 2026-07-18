<?php

namespace App\Http\Requests\Api\PreparationStation;

use App\Models\PreparationStation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePreparationStationRequest extends FormRequest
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

            'station_type' => Str::upper(
                trim(
                    (string) $this->input(
                        'station_type',
                        PreparationStation::TYPE_KITCHEN,
                    ),
                ),
            ),

            'description' => $this->nullableString(
                'description',
            ),

            'sort_order' => $this->integer(
                'sort_order',
                0,
            ),
        ];

        if ($this->has('target_minutes')) {
            $data['target_minutes'] =
                $this->input('target_minutes') === null ||
                $this->input('target_minutes') === ''
                    ? null
                    : $this->integer(
                        'target_minutes',
                    );
        }

        foreach ([
            'kds_enabled',
            'prints_commands',
            'requires_acceptance',
            'is_active',
        ] as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->boolean(
                    $field,
                );
            }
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
                    'preparation_stations',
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

            'station_type' => [
                'required',
                'string',
                Rule::in(
                    PreparationStation::stationTypes(),
                ),
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'kds_enabled' => [
                'sometimes',
                'boolean',
            ],

            'prints_commands' => [
                'sometimes',
                'boolean',
            ],

            'requires_acceptance' => [
                'sometimes',
                'boolean',
            ],

            'target_minutes' => [
                'nullable',
                'integer',
                'min:1',
                'max:1440',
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
            'code.unique' => 'Ya existe una estación con ese código en la sucursal.',
            'station_type.in' => 'El tipo de estación seleccionado no es válido.',
            'target_minutes.min' => 'El tiempo objetivo debe ser de al menos un minuto.',
            'target_minutes.max' => 'El tiempo objetivo no puede superar 1440 minutos.',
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