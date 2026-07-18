<?php

namespace App\Http\Requests\Api\Printing;

use App\Models\PrintTerminal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePrintTerminalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->exists('assigned_user_id')) {
            $data['assigned_user_id'] = $this->filled('assigned_user_id')
                ? $this->integer('assigned_user_id')
                : null;
        }

        if ($this->has('code')) {
            $data['code'] = Str::upper(trim((string) $this->input('code')));
        }

        if ($this->has('name')) {
            $data['name'] = trim((string) $this->input('name'));
        }

        if ($this->has('terminal_type')) {
            $data['terminal_type'] = Str::upper(
                trim((string) $this->input('terminal_type')),
            );
        }

        if ($this->exists('printer_name')) {
            $value = trim((string) ($this->input('printer_name') ?? ''));
            $data['printer_name'] = $value !== '' ? $value : null;
        }

        foreach (['is_default', 'auto_print', 'is_active'] as $field) {
            if ($this->has($field)) {
                $data[$field] = $this->boolean($field);
            }
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        $routeTerminal = $this->route('printTerminal');
        $terminal = $routeTerminal instanceof PrintTerminal
            ? $routeTerminal
            : null;
        $terminalId = $terminal?->id ?? $routeTerminal;
        $branchId = $this->input('branch_id', $terminal?->branch_id);

        return [
            'branch_id' => ['sometimes', 'required', 'integer', 'exists:branches,id'],
            'assigned_user_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('print_terminals', 'code')
                    ->where(fn ($query) => $query
                        ->where('branch_id', $branchId)
                        ->whereNull('deleted_at'))
                    ->ignore($terminalId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'terminal_type' => [
                'sometimes',
                'required',
                Rule::in(PrintTerminal::terminalTypes()),
            ],
            'printer_name' => ['sometimes', 'nullable', 'string', 'max:190'],
            'paper_width_mm' => ['sometimes', 'required', 'integer', Rule::in([58, 80])],
            'is_default' => ['sometimes', 'boolean'],
            'auto_print' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
