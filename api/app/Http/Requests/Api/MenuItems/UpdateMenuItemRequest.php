<?php

namespace App\Http\Requests\Api\MenuItems;

use App\Models\MenuItem;
use App\Models\PreparationStation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('menu_category_id')) {
            $data['menu_category_id'] =
                $this->integer(
                    'menu_category_id',
                );
        }

        if ($this->has('code')) {
            $data['code'] = Str::upper(
                trim(
                    (string) $this->input('code'),
                ),
            );
        }

        if ($this->has('name')) {
            $data['name'] = trim(
                (string) $this->input('name'),
            );
        }

        if ($this->exists('description')) {
            $data['description'] =
                $this->nullableString(
                    $this->input('description'),
                );
        }

        if ($this->exists('image_path')) {
            $data['image_path'] =
                $this->nullableString(
                    $this->input('image_path'),
                );
        }

        if ($this->has('unit_code')) {
            $data['unit_code'] = Str::upper(
                trim(
                    (string) $this->input(
                        'unit_code',
                    ),
                ),
            );
        }

        if ($this->has(
            'tax_affectation_code',
        )) {
            $data['tax_affectation_code'] = trim(
                (string) $this->input(
                    'tax_affectation_code',
                ),
            );
        }

        if ($this->has('tax_rate')) {
            $data['tax_rate'] =
                (float) $this->input(
                    'tax_rate',
                );
        }

        if ($this->has('is_active')) {
            $data['is_active'] =
                $this->boolean(
                    'is_active',
                );
        }

        if ($this->has('branch_settings')) {
            $data['branch_settings'] =
                $this->normalizeBranchSettings(
                    $this->input(
                        'branch_settings',
                        [],
                    ),
                );
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeMenuItem = $this->route(
            'menuItem',
        );

        $menuItemId =
            $routeMenuItem instanceof MenuItem
                ? $routeMenuItem->getKey()
                : $routeMenuItem;

        return [
            'menu_category_id' => [
                'sometimes',
                'required',
                'integer',

                Rule::exists(
                    'menu_categories',
                    'id',
                )->whereNull('deleted_at'),
            ],

            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',

                Rule::unique(
                    'menu_items',
                    'code',
                )->ignore($menuItemId),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:160',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],

            'image_path' => [
                'sometimes',
                'nullable',
                'string',
                'max:500',
            ],

            'unit_code' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
            ],

            'tax_affectation_code' => [
                'sometimes',
                'required',
                'string',
                'regex:/^[0-9]{2}$/',
            ],

            'tax_rate' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            /*
             * Cuando se envía branch_settings,
             * reemplaza la configuración actual completa.
             */
            'branch_settings' => [
                'sometimes',
                'required',
                'array',
                'min:1',
                'max:50',
            ],

            'branch_settings.*' => [
                'required',
                'array',
            ],

            'branch_settings.*.branch_id' => [
                'required_with:branch_settings',
                'integer',
                'distinct:strict',

                Rule::exists(
                    'branches',
                    'id',
                )->whereNull('deleted_at'),
            ],

            'branch_settings.*.preparation_station_id' => [
                'required_with:branch_settings',
                'integer',

                Rule::exists(
                    'preparation_stations',
                    'id',
                )->whereNull('deleted_at'),
            ],

            'branch_settings.*.sale_price' => [
                'required_with:branch_settings',
                'numeric',
                'min:0.01',
                'max:9999999999.99',
            ],

            'branch_settings.*.is_available' => [
                'required_with:branch_settings',
                'boolean',
            ],

            'branch_settings.*.sort_order' => [
                'required_with:branch_settings',
                'integer',
                'min:0',
                'max:999999',
            ],

            'branch_settings.*.is_active' => [
                'required_with:branch_settings',
                'boolean',
            ],
        ];
    }

    public function withValidator(
        Validator $validator,
    ): void {
        $validator->after(function (
            Validator $validator,
        ): void {
            if (!$this->has('branch_settings')) {
                return;
            }

            $settings = $this->input(
                'branch_settings',
                [],
            );

            if (!is_array($settings)) {
                return;
            }

            $stationIds = collect($settings)
                ->filter(
                    fn (mixed $setting): bool =>
                        is_array($setting),
                )
                ->pluck('preparation_station_id')
                ->filter()
                ->map(
                    fn (mixed $id): int => (int) $id,
                )
                ->unique()
                ->values();

            if ($stationIds->isEmpty()) {
                return;
            }

            $stations = PreparationStation::query()
                ->whereIn('id', $stationIds)
                ->get([
                    'id',
                    'branch_id',
                    'station_type',
                ])
                ->keyBy('id');

            foreach ($settings as $index => $setting) {
                if (!is_array($setting)) {
                    continue;
                }

                $branchId = isset(
                    $setting['branch_id'],
                )
                    ? (int) $setting['branch_id']
                    : null;

                $stationId = isset(
                    $setting['preparation_station_id'],
                )
                    ? (int) $setting[
                        'preparation_station_id'
                    ]
                    : null;

                if (!$branchId || !$stationId) {
                    continue;
                }

                $station = $stations->get(
                    $stationId,
                );

                if (!$station) {
                    continue;
                }

                if (
                    (int) $station->branch_id
                    !== $branchId
                ) {
                    $validator->errors()->add(
                        "branch_settings.{$index}.preparation_station_id",
                        'La estación seleccionada no pertenece a la sucursal indicada.',
                    );
                }

                if (
                    $station->station_type
                    === PreparationStation::TYPE_DISPATCH
                ) {
                    $validator->errors()->add(
                        "branch_settings.{$index}.preparation_station_id",
                        'La estación Despacho no puede preparar productos.',
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'menu_category_id.exists' =>
                'La categoría seleccionada no existe.',

            'code.regex' =>
                'El código solo puede contener letras, números, guiones y guiones bajos.',

            'code.unique' =>
                'Ya existe un producto con ese código.',

            'branch_settings.min' =>
                'Configura el producto por lo menos en una sucursal.',

            'branch_settings.*.branch_id.distinct' =>
                'No puedes repetir la misma sucursal.',

            'branch_settings.*.sale_price.min' =>
                'El precio de venta debe ser mayor a cero.',
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function normalizeBranchSettings(
        mixed $value,
    ): array {
        if (!is_array($value)) {
            return [];
        }

        return collect($value)
            ->map(function (mixed $setting): mixed {
                if (!is_array($setting)) {
                    return $setting;
                }

                return [
                    'branch_id' => isset(
                        $setting['branch_id'],
                    )
                        ? (int) $setting[
                            'branch_id'
                        ]
                        : null,

                    'preparation_station_id' => isset(
                        $setting[
                            'preparation_station_id'
                        ],
                    )
                        ? (int) $setting[
                            'preparation_station_id'
                        ]
                        : null,

                    'sale_price' => isset(
                        $setting['sale_price'],
                    )
                        && $setting['sale_price'] !== ''
                            ? (float) $setting[
                                'sale_price'
                            ]
                            : null,

                    'is_available' =>
                        $this->normalizeBoolean(
                            $setting[
                                'is_available'
                            ] ?? true,
                            true,
                        ),

                    'sort_order' => isset(
                        $setting['sort_order'],
                    )
                        ? (int) $setting[
                            'sort_order'
                        ]
                        : 0,

                    'is_active' =>
                        $this->normalizeBoolean(
                            $setting[
                                'is_active'
                            ] ?? true,
                            true,
                        ),
                ];
            })
            ->all();
    }

    private function normalizeBoolean(
        mixed $value,
        bool $default,
    ): bool {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        $normalized = filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE,
        );

        return $normalized ?? $default;
    }

    private function nullableString(
        mixed $value,
    ): ?string {
        $normalized = trim(
            (string) ($value ?? ''),
        );

        return $normalized !== ''
            ? $normalized
            : null;
    }
}