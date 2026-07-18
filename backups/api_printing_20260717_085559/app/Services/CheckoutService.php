<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Customer;
use App\Models\DiningAccount;
use App\Models\DocumentSeries;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SaleDocument;
use App\Models\SaleDocumentItem;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly DocumentNumberService $documentNumberService,
        private readonly PrintJobService $printJobService,
    ) {
    }

    public function checkout(
        TableSession $tableSession,
        array $data,
        User $user,
    ): SaleDocument {
        return DB::transaction(function () use (
            $tableSession,
            $data,
            $user,
        ): SaleDocument {
            $session = TableSession::query()
                ->lockForUpdate()
                ->findOrFail($tableSession->id);

            if ($session->status !== TableSession::STATUS_BILL_REQUESTED) {
                throw ValidationException::withMessages([
                    'table_session' => 'La atención debe tener la cuenta solicitada antes de cobrar.',
                ]);
            }

            $account = DiningAccount::query()
                ->lockForUpdate()
                ->where('table_session_id', $session->id)
                ->firstOrFail();

            if ($account->status !== DiningAccount::STATUS_PAYMENT_PENDING) {
                throw ValidationException::withMessages([
                    'table_session' => 'La cuenta no está pendiente de pago.',
                ]);
            }

            if ($account->saleDocument()->exists()) {
                throw ValidationException::withMessages([
                    'table_session' => 'Esta cuenta ya tiene un comprobante emitido.',
                ]);
            }

            $pendingItems = OrderItem::query()
                ->where('table_session_id', $session->id)
                ->whereNotIn('status', ['DELIVERED', 'CANCELLED'])
                ->exists();

            if ($pendingItems) {
                throw ValidationException::withMessages([
                    'table_session' => 'No puedes cobrar mientras existan productos pendientes.',
                ]);
            }

            $cashSession = CashSession::query()
                ->with('cashRegister')
                ->lockForUpdate()
                ->findOrFail($data['cash_session_id']);

            if (
                $cashSession->status !== CashSession::STATUS_OPEN ||
                $cashSession->active_marker !== 1
            ) {
                throw ValidationException::withMessages([
                    'cash_session_id' => 'La sesión de caja no está abierta.',
                ]);
            }

            if ($cashSession->cashRegister->branch_id !== $session->branch_id) {
                throw ValidationException::withMessages([
                    'cash_session_id' => 'La caja abierta no pertenece a la sucursal de la atención.',
                ]);
            }

            $customer = $this->resolveCustomer(
                $data['document_type'],
                $data['customer_id'] ?? null,
                $data['customer'] ?? null,
            );

            $paymentMethods = PaymentMethod::query()
                ->whereIn(
                    'id',
                    collect($data['payments'])->pluck('payment_method_id'),
                )
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            if ($paymentMethods->count() !== collect($data['payments'])
                ->pluck('payment_method_id')
                ->unique()
                ->count()) {
                throw ValidationException::withMessages([
                    'payments' => 'Uno o más métodos de pago están inactivos o no existen.',
                ]);
            }

            $paymentTotal = round(
                collect($data['payments'])->sum(
                    fn (array $payment): float => (float) $payment['amount'],
                ),
                2,
            );

            $accountTotal = round((float) $account->balance, 2);

            if (abs($paymentTotal - $accountTotal) > 0.009) {
                throw ValidationException::withMessages([
                    'payments' => sprintf(
                        'La suma de pagos debe ser exactamente S/ %.2f.',
                        $accountTotal,
                    ),
                ]);
            }

            foreach ($data['payments'] as $paymentData) {
                $method = $paymentMethods->get(
                    (int) $paymentData['payment_method_id'],
                );

                $amount = round((float) $paymentData['amount'], 2);
                $received = isset($paymentData['received_amount'])
                    ? round((float) $paymentData['received_amount'], 2)
                    : $amount;

                if ($method->allows_change && $received < $amount) {
                    throw ValidationException::withMessages([
                        'payments' => "El monto recibido para {$method->name} no puede ser menor al importe aplicado.",
                    ]);
                }

                if (!$method->allows_change) {
                    $received = $amount;
                }

                if ($method->requires_reference && empty($paymentData['reference'])) {
                    throw ValidationException::withMessages([
                        'payments' => "El método {$method->name} requiere un número de operación o referencia.",
                    ]);
                }

                Payment::query()->create([
                    'dining_account_id' => $account->id,
                    'cash_session_id' => $cashSession->id,
                    'payment_method_id' => $method->id,
                    'received_by' => $user->id,
                    'amount' => $amount,
                    'received_amount' => $received,
                    'change_amount' => max(0, round($received - $amount, 2)),
                    'reference' => $paymentData['reference'] ?? null,
                    'status' => Payment::STATUS_COMPLETED,
                    'paid_at' => now(),
                ]);
            }

            $numberData = $this->documentNumberService->next(
                $session->branch_id,
                $data['document_type'],
            );

            $document = SaleDocument::query()->create([
                'dining_account_id' => $account->id,
                'table_session_id' => $session->id,
                'branch_id' => $session->branch_id,
                'customer_id' => $customer->id,
                'document_series_id' => $numberData['model']->id,
                'issued_by' => $user->id,
                'document_type' => $data['document_type'],
                'series' => $numberData['model']->series,
                'number' => $numberData['number'],
                'full_number' => $numberData['full_number'],
                'issued_at' => now(),
                'currency_code' => 'PEN',
                'customer_document_type' => $customer->document_type,
                'customer_document_number' => $customer->document_number,
                'customer_name' => $customer->name,
                'customer_address' => $customer->address,
                'subtotal' => $account->subtotal,
                'discount_amount' => $account->discount_amount,
                'tax_amount' => $account->tax_amount,
                'total' => $account->total,
                'status' => SaleDocument::STATUS_ISSUED,
                'sunat_status' => $data['document_type'] === DocumentSeries::TYPE_TICKET
                    ? 'NOT_APPLICABLE'
                    : 'PENDING_INTEGRATION',
            ]);

            $items = OrderItem::query()
                ->where('table_session_id', $session->id)
                ->where('status', '!=', 'CANCELLED')
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                SaleDocumentItem::query()->create([
                    'sale_document_id' => $document->id,
                    'menu_item_id' => $item->menu_item_id,
                    'item_code' => $item->item_code,
                    'description' => $item->item_name,
                    'unit_code' => $item->unit_code,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                    'tax_amount' => $item->tax_amount,
                    'total' => $item->total,
                    'tax_rate' => $item->tax_rate,
                    'tax_affectation_code' => $item->tax_affectation_code,
                ]);
            }

            $now = now();

            $account->update([
                'customer_id' => $customer->id,
                'status' => DiningAccount::STATUS_PAID,
                'paid_amount' => $account->total,
                'balance' => 0,
                'paid_at' => $now,
            ]);

            $session->update([
                'status' => TableSession::STATUS_CLOSED,
                'active_marker' => null,
                'closed_at' => $now,
            ]);

            $this->printJobService->createSaleDocumentJob($document);

            return $document->load([
                'branch:id,code,name,legal_name,ruc,address,district,province,department,currency_code',
                'customer',
                'issuer:id,name,username',
                'items',
                'account.payments.method',
                'tableSession.restaurantTable:id,dining_room_id,code,name',
                'tableSession.diningRoom:id,branch_id,code,name',
                'tableSession.waiter:id,name,username',
            ]);
        }, 3);
    }

    private function resolveCustomer(
        string $documentType,
        ?int $customerId,
        ?array $customerData,
    ): Customer {
        if ($customerId) {
            $customer = Customer::query()
                ->whereKey($customerId)
                ->where('is_active', true)
                ->first();

            if (!$customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'El cliente seleccionado no existe o está inactivo.',
                ]);
            }

            $this->validateCustomerForDocument($documentType, $customer);

            return $customer;
        }

        if (is_array($customerData)) {
            $customer = Customer::query()->updateOrCreate(
                [
                    'document_type' => $customerData['document_type'],
                    'document_number' => $customerData['document_number'],
                ],
                [
                    'name' => $customerData['name'],
                    'trade_name' => $customerData['trade_name'] ?? null,
                    'address' => $customerData['address'] ?? null,
                    'phone' => $customerData['phone'] ?? null,
                    'email' => $customerData['email'] ?? null,
                    'is_active' => true,
                ],
            );

            $this->validateCustomerForDocument($documentType, $customer);

            return $customer;
        }

        $customer = Customer::query()
            ->where('document_type', Customer::DOCUMENT_NONE)
            ->whereNull('document_number')
            ->where('is_active', true)
            ->first();

        if (!$customer) {
            throw ValidationException::withMessages([
                'customer' => 'No se encontró el cliente general.',
            ]);
        }

        $this->validateCustomerForDocument($documentType, $customer);

        return $customer;
    }

    private function validateCustomerForDocument(
        string $documentType,
        Customer $customer,
    ): void {
        if ($documentType === DocumentSeries::TYPE_TICKET) {
            return;
        }

        if ($documentType === DocumentSeries::TYPE_BOLETA) {
            if (!in_array(
                $customer->document_type,
                [
                    Customer::DOCUMENT_DNI,
                    Customer::DOCUMENT_CE,
                    Customer::DOCUMENT_PASSPORT,
                ],
                true,
            )) {
                throw ValidationException::withMessages([
                    'customer' => 'El cliente no tiene un documento válido para boleta.',
                ]);
            }

            if (
                $customer->document_type === Customer::DOCUMENT_DNI &&
                strlen(preg_replace('/\D+/', '', (string) $customer->document_number)) !== 8
            ) {
                throw ValidationException::withMessages([
                    'customer' => 'El DNI del cliente debe tener 8 dígitos.',
                ]);
            }
        }

        if ($documentType === DocumentSeries::TYPE_FACTURA) {
            if (
                $customer->document_type !== Customer::DOCUMENT_RUC ||
                strlen(preg_replace('/\D+/', '', (string) $customer->document_number)) !== 11
            ) {
                throw ValidationException::withMessages([
                    'customer' => 'La factura requiere un cliente con RUC de 11 dígitos.',
                ]);
            }

            if (!$customer->address) {
                throw ValidationException::withMessages([
                    'customer' => 'La factura requiere la dirección fiscal del cliente.',
                ]);
            }
        }
    }
}
