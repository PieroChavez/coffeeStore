<?php

namespace App\Http\Requests\Api\Printing;

use App\Models\PrintTerminal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePrintTerminalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'assigned_user_id' => $this->filled('assigned_user_id')
                ? $this->integer('assigned_user_id')
                : null,
            'code' => Str::upper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
            'terminal_type' => Str::upper(
                trim((string) $this->input('terminal_type', PrintTerminal::TYPE_GENERAL)),
            ),
            'printer_name' => $this->nullableString($this->input('printer_name')),
            'paper_width_mm' => (int) $this->input('paper_width_mm', 80),
            'is_default' => $this->boolean('is_default'),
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
            'assigned_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('print_terminals', 'code')
                    ->where(fn ($query) => $query
                        ->where('branch_id', $this->integer('branch_id'))
                        ->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:120'],
            'terminal_type' => [
                'required',
                Rule::in(PrintTerminal::terminalTypes()),
            ],
            'printer_name' => ['nullable', 'string', 'max:190'],
            'paper_width_mm' => ['required', 'integer', Rule::in([58, 80])],
            'is_default' => ['required', 'boolean'],
            'auto_print' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'settings' => ['nullable', 'array'],
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value !== '' ? $value : null;
    }
}
