<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Checkout\CheckoutRequest;
use App\Http\Resources\SaleDocumentResource;
use App\Models\TableSession;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function store(
        CheckoutRequest $request,
        TableSession $tableSession,
        CheckoutService $service,
    ): JsonResponse {
        $document = $service->checkout(
            $tableSession,
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Cobro y comprobante registrados correctamente.',
            'data' => new SaleDocumentResource($document),
        ], 201);
    }
}
