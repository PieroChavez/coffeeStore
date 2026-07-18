<?php

namespace App\Http\Requests\Api\Printing;

use App\Models\PreparationStation;
use App\Models\PrintTerminal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStationPrintAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'copies' => (int) $this->input('copies', 1),
            'auto_print' => $this->has('auto_print')
                ? $this->boolean('auto_print')
                : true,
            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : true,
        ]);
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'preparation_station_id' => [
                'required',
                'integer',
                'exists:preparation_stations,id',
            ],
            'print_terminal_id' => [
                'required',
                'integer',
                'exists:print_terminals,id',
            ],
            'copies' => ['required', 'integer', 'min:1', 'max:3'],
            'auto_print' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $branchId = $this->integer('branch_id');
            $station = PreparationStation::query()->find(
                $this->integer('preparation_station_id'),
            );
            $terminal = PrintTerminal::query()->find(
                $this->integer('print_terminal_id'),
            );

            if ($station && (int) $station->branch_id !== $branchId) {
                $validator->errors()->add(
                    'preparation_station_id',
                    'La estación no pertenece a la sucursal seleccionada.',
                );
            }

            if ($terminal && (int) $terminal->branch_id !== $branchId) {
                $validator->errors()->add(
                    'print_terminal_id',
                    'La terminal no pertenece a la sucursal seleccionada.',
                );
            }
        });
    }
}
