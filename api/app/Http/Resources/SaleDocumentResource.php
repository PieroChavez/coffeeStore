<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dining_account_id' => $this->dining_account_id,
            'table_session_id' => $this->table_session_id,
            'branch_id' => $this->branch_id,
            'customer_id' => $this->customer_id,
            'document_type' => $this->document_type,
            'series' => $this->series,
            'number' => $this->number,
            'full_number' => $this->full_number,
            'issued_at' => $this->issued_at?->toIso8601String(),
            'currency_code' => $this->currency_code,
            'customer_document_type' => $this->customer_document_type,
            'customer_document_number' => $this->customer_document_number,
            'customer_name' => $this->customer_name,
            'customer_address' => $this->customer_address,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'tax_amount' => (float) $this->tax_amount,
            'total' => (float) $this->total,
            'status' => $this->status,
            'sunat_status' => $this->sunat_status,

            'branch' => $this->whenLoaded(
                'branch',
                fn (): array => [
                    'id' => $this->branch->id,
                    'code' => $this->branch->code,
                    'name' => $this->branch->name,
                    'legal_name' => $this->branch->legal_name,
                    'ruc' => $this->branch->ruc,
                    'address' => $this->branch->address,
                    'district' => $this->branch->district,
                    'province' => $this->branch->province,
                    'department' => $this->branch->department,
                ],
            ),

            'customer' => CustomerResource::make(
                $this->whenLoaded('customer'),
            ),

            'issuer' => $this->whenLoaded(
                'issuer',
                fn (): array => [
                    'id' => $this->issuer->id,
                    'name' => $this->issuer->name,
                    'username' => $this->issuer->username,
                ],
            ),

            'items' => SaleDocumentItemResource::collection(
                $this->whenLoaded('items'),
            ),

            'account' => DiningAccountResource::make(
                $this->whenLoaded('account'),
            ),

            'table_session' => TableSessionResource::make(
                $this->whenLoaded('tableSession'),
            ),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
