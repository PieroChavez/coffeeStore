<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cash_register_id' => $this->cash_register_id,
            'status' => $this->status,
            'opening_amount' => (float) $this->opening_amount,
            'expected_amount' => (float) $this->expected_amount,
            'counted_amount' => $this->counted_amount !== null
                ? (float) $this->counted_amount
                : null,
            'difference_amount' => $this->difference_amount !== null
                ? (float) $this->difference_amount
                : null,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),

            'cash_register' => $this->whenLoaded(
                'cashRegister',
                function (): array {
                    return [
                        'id' => $this->cashRegister->id,
                        'code' => $this->cashRegister->code,
                        'name' => $this->cashRegister->name,
                        'branch' => $this->cashRegister->relationLoaded('branch')
                            ? [
                                'id' => $this->cashRegister->branch->id,
                                'code' => $this->cashRegister->branch->code,
                                'name' => $this->cashRegister->branch->name,
                            ]
                            : null,
                    ];
                },
            ),

            'opened_by' => $this->whenLoaded(
                'openedBy',
                fn (): array => [
                    'id' => $this->openedBy->id,
                    'name' => $this->openedBy->name,
                    'username' => $this->openedBy->username,
                ],
            ),

            'closed_by' => $this->whenLoaded(
                'closedBy',
                fn (): ?array => $this->closedBy
                    ? [
                        'id' => $this->closedBy->id,
                        'name' => $this->closedBy->name,
                        'username' => $this->closedBy->username,
                    ]
                    : null,
            ),

            'payments' => PaymentResource::collection(
                $this->whenLoaded('payments'),
            ),
        ];
    }
}
