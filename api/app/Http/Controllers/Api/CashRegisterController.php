<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashRegister;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashRegisterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $query = CashRegister::query()
            ->with('branch:id,code,name')
            ->orderBy('name');

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Cajas obtenidas correctamente.',
            'data' => $query->get()->map(fn (CashRegister $register): array => [
                'id' => $register->id,
                'branch_id' => $register->branch_id,
                'code' => $register->code,
                'name' => $register->name,
                'is_active' => $register->is_active,
                'branch' => [
                    'id' => $register->branch->id,
                    'code' => $register->branch->code,
                    'name' => $register->branch->name,
                ],
            ]),
        ]);
    }
}
