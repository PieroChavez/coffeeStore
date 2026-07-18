<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\OrderCommand;
use App\Models\PreparationTicket;
use App\Models\PrintTerminal;
use App\Models\SaleDocument;
use App\Models\TableSession;

class PrintPayloadBuilder
{
    public function preparationTicket(
        PreparationTicket $ticket,
        PrintTerminal $terminal,
    ): array {
        $ticket->loadMissing([
            'station.branch',
            'tableSession.branch',
            'tableSession.restaurantTable',
            'tableSession.diningRoom',
            'tableSession.waiter',
            'orderCommand.creator',
            'items',
        ]);

        $session = $ticket->tableSession;
        $command = $ticket->orderCommand;
        $branch = $session->branch ?? $ticket->station->branch;

        return [
            'version' => 1,
            'kind' => 'PREPARATION',
            'title' => 'COMANDA '.mb_strtoupper($ticket->station->name),
            'paper_width_mm' => $terminal->paper_width_mm,
            'issuer' => $this->issuer($branch),
            'terminal' => $this->terminal($terminal),
            'station' => [
                'id' => $ticket->station->id,
                'code' => $ticket->station->code,
                'name' => $ticket->station->name,
                'station_type' => $ticket->station->station_type,
            ],
            'ticket' => [
                'id' => $ticket->id,
                'status' => $ticket->status,
                'received_at' => $ticket->received_at?->toIso8601String(),
            ],
            'command' => [
                'id' => $command->id,
                'number' => $command->command_number,
                'notes' => $command->notes,
                'sent_at' => $command->sent_at?->toIso8601String(),
            ],
            'table' => [
                'session_id' => $session->id,
                'room' => $session->diningRoom?->name,
                'code' => $session->restaurantTable?->code,
                'name' => $session->restaurantTable?->name,
                'guest_count' => $session->guest_count,
            ],
            'waiter' => [
                'id' => $session->waiter?->id,
                'name' => $session->waiter?->name,
                'username' => $session->waiter?->username,
            ],
            'created_by' => [
                'id' => $command->creator?->id,
                'name' => $command->creator?->name,
                'username' => $command->creator?->username,
            ],
            'items' => $ticket->items
                ->where('status', '!=', PreparationTicket::STATUS_CANCELLED)
                ->map(fn ($item): array => [
                    'id' => $item->id,
                    'code' => $item->item_code,
                    'name' => $item->item_name,
                    'quantity' => (float) $item->quantity,
                    'unit_code' => $item->unit_code,
                    'notes' => $item->notes,
                ])
                ->values()
                ->all(),
            'footer' => [
                'NO INCLUYE PRECIOS',
                'Preparar según las observaciones.',
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    public function dispatchSummary(
        OrderCommand $command,
        PrintTerminal $terminal,
    ): array {
        $command->loadMissing([
            'tableSession.branch',
            'tableSession.restaurantTable',
            'tableSession.diningRoom',
            'tableSession.waiter',
            'creator',
            'preparationTickets.station',
            'preparationTickets.items',
        ]);

        $session = $command->tableSession;

        $items = $command->preparationTickets
            ->flatMap(function (PreparationTicket $ticket) {
                return $ticket->items
                    ->where('status', '!=', PreparationTicket::STATUS_CANCELLED)
                    ->map(fn ($item): array => [
                        'id' => $item->id,
                        'code' => $item->item_code,
                        'name' => $item->item_name,
                        'quantity' => (float) $item->quantity,
                        'notes' => $item->notes,
                        'station' => $ticket->station?->name,
                        'status' => $item->status,
                    ]);
            })
            ->values()
            ->all();

        return [
            'version' => 1,
            'kind' => 'DISPATCH_SUMMARY',
            'title' => 'PEDIDO LISTO PARA DESPACHO',
            'paper_width_mm' => $terminal->paper_width_mm,
            'issuer' => $this->issuer($session->branch),
            'terminal' => $this->terminal($terminal),
            'command' => [
                'id' => $command->id,
                'number' => $command->command_number,
                'notes' => $command->notes,
                'status' => $command->status,
                'sent_at' => $command->sent_at?->toIso8601String(),
            ],
            'table' => [
                'session_id' => $session->id,
                'room' => $session->diningRoom?->name,
                'code' => $session->restaurantTable?->code,
                'name' => $session->restaurantTable?->name,
                'guest_count' => $session->guest_count,
            ],
            'waiter' => [
                'id' => $session->waiter?->id,
                'name' => $session->waiter?->name,
                'username' => $session->waiter?->username,
            ],
            'items' => $items,
            'footer' => [
                'VERIFICAR EL PEDIDO COMPLETO',
                'ENTREGAR AL MOZO RESPONSABLE',
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }


    public function preBill(
        TableSession $session,
        PrintTerminal $terminal,
    ): array {
        $session->loadMissing([
            'branch',
            'diningRoom',
            'restaurantTable',
            'waiter',
            'account',
            'orderItems',
        ]);

        $account = $session->account;

        $items = $session->orderItems
            ->where('status', '!=', 'CANCELLED')
            ->sortBy('id')
            ->map(fn ($item): array => [
                'id' => $item->id,
                'code' => $item->item_code,
                'description' => $item->item_name,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) $item->subtotal,
                'tax_amount' => (float) $item->tax_amount,
                'total' => (float) $item->total,
                'notes' => $item->notes,
            ])
            ->values()
            ->all();

        return [
            'version' => 1,
            'kind' => 'PRE_BILL',
            'title' => 'PRECUENTA',
            'paper_width_mm' => $terminal->paper_width_mm,
            'issuer' => $this->issuer($session->branch),
            'terminal' => $this->terminal($terminal),
            'pre_bill' => [
                'reference' => 'PRE-'.str_pad((string) $session->id, 6, '0', STR_PAD_LEFT),
                'table_session_id' => $session->id,
                'dining_account_id' => $account?->id,
                'requested_at' => $session->bill_requested_at?->toIso8601String()
                    ?? now()->toIso8601String(),
            ],
            'table' => [
                'session_id' => $session->id,
                'room' => $session->diningRoom?->name,
                'code' => $session->restaurantTable?->code,
                'name' => $session->restaurantTable?->name,
                'guest_count' => $session->guest_count,
                'waiter' => $session->waiter?->name,
            ],
            'waiter' => [
                'id' => $session->waiter?->id,
                'name' => $session->waiter?->name,
                'username' => $session->waiter?->username,
            ],
            'items' => $items,
            'totals' => [
                'subtotal' => (float) ($account?->subtotal ?? 0),
                'discount_amount' => (float) ($account?->discount_amount ?? 0),
                'tax_amount' => (float) ($account?->tax_amount ?? 0),
                'total' => (float) ($account?->total ?? 0),
            ],
            'footer' => [
                'NO ES COMPROBANTE DE PAGO',
                'Revise su consumo antes de pagar.',
                'Solicite su boleta o factura en Caja.',
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    public function saleDocument(
        SaleDocument $document,
        PrintTerminal $terminal,
    ): array {
        $document->loadMissing([
            'branch',
            'customer',
            'issuer',
            'items',
            'account.payments.method',
            'tableSession.restaurantTable',
            'tableSession.diningRoom',
            'tableSession.waiter',
        ]);

        return [
            'version' => 1,
            'kind' => 'SALE_DOCUMENT',
            'title' => $this->documentTitle($document->document_type),
            'paper_width_mm' => $terminal->paper_width_mm,
            'issuer' => $this->issuer($document->branch),
            'terminal' => $this->terminal($terminal),
            'document' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'series' => $document->series,
                'number' => $document->number,
                'full_number' => $document->full_number,
                'issued_at' => $document->issued_at?->toIso8601String(),
                'currency_code' => $document->currency_code,
                'status' => $document->status,
                'sunat_status' => $document->sunat_status,
            ],
            'customer' => [
                'document_type' => $document->customer_document_type,
                'document_number' => $document->customer_document_number,
                'name' => $document->customer_name,
                'address' => $document->customer_address,
            ],
            'table' => [
                'session_id' => $document->table_session_id,
                'room' => $document->tableSession?->diningRoom?->name,
                'code' => $document->tableSession?->restaurantTable?->code,
                'name' => $document->tableSession?->restaurantTable?->name,
                'waiter' => $document->tableSession?->waiter?->name,
            ],
            'items' => $document->items
                ->map(fn ($item): array => [
                    'id' => $item->id,
                    'code' => $item->item_code,
                    'description' => $item->description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'tax_amount' => (float) $item->tax_amount,
                    'total' => (float) $item->total,
                ])
                ->values()
                ->all(),
            'totals' => [
                'subtotal' => (float) $document->subtotal,
                'discount_amount' => (float) $document->discount_amount,
                'tax_amount' => (float) $document->tax_amount,
                'total' => (float) $document->total,
            ],
            'payments' => $document->account?->payments
                ?->map(fn ($payment): array => [
                    'method_code' => $payment->method?->code,
                    'method_name' => $payment->method?->name,
                    'amount' => (float) $payment->amount,
                    'received_amount' => (float) $payment->received_amount,
                    'change_amount' => (float) $payment->change_amount,
                    'reference' => $payment->reference,
                ])
                ->values()
                ->all() ?? [],
            'issued_by' => [
                'id' => $document->issuer?->id,
                'name' => $document->issuer?->name,
                'username' => $document->issuer?->username,
            ],
            'footer' => [
                'Gracias por su preferencia.',
                'Documento interno hasta integrar emisión electrónica SUNAT.',
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    public function test(PrintTerminal $terminal): array
    {
        return [
            'version' => 1,
            'kind' => 'TEST',
            'title' => 'PRUEBA DE IMPRESIÓN',
            'paper_width_mm' => $terminal->paper_width_mm,
            'terminal' => $this->terminal($terminal),
            'lines' => [
                'FLOR Y CANELA LOUNGE BAR S.A.C.',
                'Terminal: '.$terminal->name,
                'Impresora: '.($terminal->printer_name ?: 'Sin seleccionar'),
                'La conexión con la API funciona.',
            ],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function terminal(PrintTerminal $terminal): array
    {
        return [
            'id' => $terminal->id,
            'code' => $terminal->code,
            'name' => $terminal->name,
            'terminal_type' => $terminal->terminal_type,
            'printer_name' => $terminal->printer_name,
            'paper_width_mm' => $terminal->paper_width_mm,
        ];
    }

    private function issuer(?Branch $branch): array
    {
        return [
            'branch_id' => $branch?->id,
            'branch_name' => $branch?->name,
            'legal_name' => $branch?->legal_name
                ?: config('printing.issuer.legal_name'),
            'ruc' => $branch?->ruc ?: config('printing.issuer.ruc'),
            'address' => $branch?->address
                ?: config('printing.issuer.address'),
            'district' => $branch?->district
                ?: config('printing.issuer.district'),
            'province' => $branch?->province
                ?: config('printing.issuer.province'),
            'department' => $branch?->department
                ?: config('printing.issuer.department'),
            'phone' => $branch?->phone ?: config('printing.issuer.phone'),
            'email' => $branch?->email ?: config('printing.issuer.email'),
        ];
    }

    private function documentTitle(string $documentType): string
    {
        return match ($documentType) {
            'BOLETA' => 'BOLETA DE VENTA',
            'FACTURA' => 'FACTURA DE VENTA',
            default => 'TICKET DE VENTA',
        };
    }
}
