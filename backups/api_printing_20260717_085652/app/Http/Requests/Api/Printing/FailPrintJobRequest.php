<?php

namespace App\Http\Requests\Api\Printing;

use Illuminate\Foundation\Http\FormRequest;

class FailPrintJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'claim_token' => ['required', 'uuid'],
            'error_message' => ['required', 'string', 'max:2000'],
        ];
    }
}
