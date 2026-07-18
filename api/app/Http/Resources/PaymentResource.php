<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dining_account_id' => $this->dining_account_id,
            'cash_session_id' => $this->cash_session_id,
            'payment_method_id' => $this->payment_method_id,
            'amount' => (float) $this->amount,
            'received_amount' => (float) $this->received_amount,
            'change_amount' => (float) $this->change_amount,
            'reference' => $this->reference,
            'status' => $this->status,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'method' => $this->whenLoaded(
                'method',
                fn (): array => [
                    'id' => $this->method->id,
                    'code' => $this->method->code,
                    'name' => $this->method->name,
                ],
            ),
            'receiver' => $this->whenLoaded(
                'receiver',
                fn (): array => [
                    'id' => $this->receiver->id,
                    'name' => $this->receiver->name,
                    'username' => $this->receiver->username,
                ],
            ),
        ];
    }
}
