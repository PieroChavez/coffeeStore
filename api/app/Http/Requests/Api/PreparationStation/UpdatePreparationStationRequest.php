<?php

namespace App\Http\Requests\Api\PreparationStation;

use App\Models\PreparationStation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePreparationStationRequest extends FormRequest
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

        if ($this->has('station_type')) {
            $data['station_type'] = Str::upper(
                trim(
                    (string) $this->input(
                        'station_type',
                    ),
                ),
            );
        }

        if ($this->has('description')) {
            $data['description'] =
                $this->nullableString(
                    'description',
                );
        }

        if ($this->has('target_minutes')) {
            $data['target_minutes'] =
                $this->input('target_minutes') === null ||
                $this->input('target_minutes') === ''
                    ? null
                    : $this->integer(
                        'target_minutes',
                    );
        }

        if ($this->has('sort_order')) {
            $data['sort_order'] = $this->integer(
                'sort_order',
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
        $routeStation = $this->route(
            'preparationStation',
        );

        $station =
            $routeStation instanceof PreparationStation
                ? $routeStation
                : PreparationStation::query()->find(
                    $routeStation,
                );

        $stationId = $station?->getKey();

        $branchId = $this->has('branch_id')
            ? $this->integer('branch_id')
            : $station?->branch_id;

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
                    'preparation_stations',
                    'code',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'branch_id',
                            $branchId,
                        ),
                    )
                    ->ignore($stationId),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:120',
            ],

            'station_type' => [
                'sometimes',
                'required',
                'string',
                Rule::in(
                    PreparationStation::stationTypes(),
                ),
            ],

            'description' => [
                'sometimes',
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
                'sometimes',
                'nullable',
                'integer',
                'min:1',
                'max:1440',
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