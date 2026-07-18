<?php

namespace App\Http\Requests\Api\Operations;

use Illuminate\Foundation\Http\FormRequest;

class OpenTableSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'branch_id' => $this->integer('branch_id'),
            'dining_room_id' => $this->integer('dining_room_id'),
            'restaurant_table_id' => $this->integer('restaurant_table_id'),
            'guest_count' => $this->integer('guest_count', 1),
            'notes' => $this->nullableString('notes'),
        ]);
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'dining_room_id' => ['required', 'integer', 'exists:dining_rooms,id'],
            'restaurant_table_id' => [
                'required',
                'integer',
                'exists:restaurant_tables,id',
            ],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function nullableString(string $key): ?string
    {
        $value = trim((string) $this->input($key, ''));

        return $value !== '' ? $value : null;
    }
}
