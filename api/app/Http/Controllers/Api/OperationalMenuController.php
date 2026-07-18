<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OperationalMenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationalMenuController extends Controller
{
    public function index(
        Request $request,
        OperationalMenuService $service,
    ): JsonResponse {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Carta operativa obtenida correctamente.',
            'data' => $service->forBranch((int) $data['branch_id']),
        ]);
    }
}
