<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Customers\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'document_type' => ['nullable', 'string', 'max:15'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Customer::query();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($customerQuery) use ($search): void {
                $customerQuery
                    ->where('document_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('trade_name', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['document_type'])) {
            $query->where(
                'document_type',
                strtoupper($filters['document_type']),
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $customers = $query
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 30))
            ->withQueryString();

        return CustomerResource::collection($customers)->additional([
            'success' => true,
            'message' => 'Clientes obtenidos correctamente.',
        ]);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::query()->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Cliente registrado correctamente.',
            'data' => new CustomerResource($customer),
        ], 201);
    }

    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Cliente obtenido correctamente.',
            'data' => new CustomerResource($customer),
        ]);
    }
}
