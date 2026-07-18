<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PrintJobResource;
use App\Models\TableSession;
use App\Services\TableSessionService;
use Illuminate\Http\JsonResponse;

class PreBillController extends Controller
{
    public function reprint(
        TableSession $tableSession,
        TableSessionService $service,
    ): JsonResponse {
        $job = $service->reprintPreBill($tableSession);

        return response()->json([
            'success' => true,
            'message' => 'Precuenta enviada nuevamente a la impresora de Caja.',
            'data' => new PrintJobResource(
                $job->load('terminal'),
            ),
        ], 201);
    }
}
