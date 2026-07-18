<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Operations\StoreOrderCommandRequest;
use App\Http\Resources\OrderCommandResource;
use App\Models\TableSession;
use App\Services\OrderCommandService;
use Illuminate\Http\JsonResponse;

class OrderCommandController extends Controller
{
    public function store(
        StoreOrderCommandRequest $request,
        TableSession $tableSession,
        OrderCommandService $service,
    ): JsonResponse {
        $command = $service->create(
            $tableSession,
            $request->validated(),
            $request->user(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Comanda enviada correctamente.',
            'data' => new OrderCommandResource($command),
        ], 201);
    }
}
