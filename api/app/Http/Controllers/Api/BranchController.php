<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Branch\StoreBranchRequest;
use App\Http\Requests\Api\Branch\UpdateBranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function index(
        Request $request,
    ): AnonymousResourceCollection {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:150',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'is_main' => [
                'nullable',
                'boolean',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $query = Branch::query();

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(
                function ($branchQuery) use ($search): void {
                    $branchQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere(
                            'legal_name',
                            'like',
                            "%{$search}%",
                        )
                        ->orWhere('ruc', 'like', "%{$search}%")
                        ->orWhere(
                            'address',
                            'like',
                            "%{$search}%",
                        );
                },
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where(
                'is_active',
                (bool) $filters['is_active'],
            );
        }

        if (array_key_exists('is_main', $filters)) {
            $query->where(
                'is_main',
                (bool) $filters['is_main'],
            );
        }

        $branches = $query
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->paginate(
                (int) ($filters['per_page'] ?? 15),
            )
            ->withQueryString();

        return BranchResource::collection($branches)
            ->additional([
                'success' => true,
                'message' => 'Sucursales obtenidas correctamente.',
            ]);
    }

    public function store(
        StoreBranchRequest $request,
    ): JsonResponse {
        $branch = DB::transaction(
            function () use ($request): Branch {
                $data = $request->validated();

                /*
                 * La primera sucursal creada será siempre
                 * la sede principal.
                 */
                if (!Branch::query()->exists()) {
                    $data['is_main'] = true;
                    $data['is_active'] = true;
                }

                if (($data['is_main'] ?? false) === true) {
                    Branch::query()->update([
                        'is_main' => false,
                    ]);

                    $data['is_active'] = true;
                }

                return Branch::query()->create($data);
            },
        );

        return response()->json([
            'success' => true,
            'message' => 'Sucursal creada correctamente.',
            'data' => new BranchResource($branch),
        ], 201);
    }

    public function show(
        Branch $branch,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Sucursal obtenida correctamente.',
            'data' => new BranchResource($branch),
        ]);
    }

    public function update(
        UpdateBranchRequest $request,
        Branch $branch,
    ): JsonResponse {
        $data = $request->validated();

        if (
            $branch->is_main &&
            array_key_exists('is_main', $data) &&
            $data['is_main'] === false
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Primero debes establecer otra sucursal como principal.',
            ], 422);
        }

        if (
            $branch->is_main &&
            array_key_exists('is_active', $data) &&
            $data['is_active'] === false
        ) {
            return response()->json([
                'success' => false,
                'message' => 'La sucursal principal no puede ser desactivada.',
            ], 422);
        }

        $branch = DB::transaction(
            function () use ($branch, $data): Branch {
                if (($data['is_main'] ?? false) === true) {
                    Branch::query()
                        ->whereKeyNot($branch->getKey())
                        ->update([
                            'is_main' => false,
                        ]);

                    $data['is_active'] = true;
                }

                $branch->update($data);

                return $branch->refresh();
            },
        );

        return response()->json([
            'success' => true,
            'message' => 'Sucursal actualizada correctamente.',
            'data' => new BranchResource($branch),
        ]);
    }

    public function destroy(
        Branch $branch,
    ): JsonResponse {
        if ($branch->is_main) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar la sucursal principal. Primero establece otra como principal.',
            ], 422);
        }

        $branch->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sucursal eliminada correctamente.',
        ]);
    }
}