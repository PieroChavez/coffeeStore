<?php

namespace App\Http\Requests\Api\Operations;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderCommandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->map(function (mixed $item): mixed {
                if (!is_array($item)) {
                    return $item;
                }

                return [
                    ...$item,
                    'branch_menu_item_id' => isset($item['branch_menu_item_id'])
                        ? (int) $item['branch_menu_item_id']
                        : null,
                    'quantity' => isset($item['quantity'])
                        ? (float) $item['quantity']
                        : null,
                    'notes' => $this->normalizeNullableString($item['notes'] ?? null),
                ];
            })
            ->all();

        $this->merge([
            'notes' => $this->normalizeNullableString($this->input('notes')),
            'items' => $items,
        ]);
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.branch_menu_item_id' => [
                'required',
                'integer',
                'exists:branch_menu_items,id',
            ],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized !== '' ? $normalized : null;
    }
}
