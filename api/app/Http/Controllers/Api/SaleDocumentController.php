<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SaleDocumentResource;
use App\Models\SaleDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SaleDocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'document_type' => ['nullable', 'string', 'max:20'],
            'search' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = SaleDocument::query()->with([
            'branch:id,code,name,legal_name,ruc,address,district,province,department',
            'customer',
            'issuer:id,name,username',
        ]);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['document_type'])) {
            $query->where(
                'document_type',
                strtoupper($filters['document_type']),
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($documentQuery) use ($search): void {
                $documentQuery
                    ->where('full_number', 'like', "%{$search}%")
                    ->orWhere('customer_document_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('issued_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('issued_at', '<=', $filters['date_to']);
        }

        $documents = $query
            ->latest('issued_at')
            ->paginate((int) ($filters['per_page'] ?? 30))
            ->withQueryString();

        return SaleDocumentResource::collection($documents)->additional([
            'success' => true,
            'message' => 'Comprobantes obtenidos correctamente.',
        ]);
    }

    public function show(SaleDocument $saleDocument): JsonResponse
    {
        $saleDocument->load([
            'branch:id,code,name,legal_name,ruc,address,district,province,department,currency_code',
            'customer',
            'issuer:id,name,username',
            'items',
            'account.payments.method',
            'account.payments.receiver:id,name,username',
            'tableSession.restaurantTable:id,dining_room_id,code,name',
            'tableSession.diningRoom:id,branch_id,code,name',
            'tableSession.waiter:id,name,username',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Comprobante obtenido correctamente.',
            'data' => new SaleDocumentResource($saleDocument),
        ]);
    }
}
