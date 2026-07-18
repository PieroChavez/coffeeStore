<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Printing\StorePrintTerminalRequest;
use App\Http\Requests\Api\Printing\UpdatePrintTerminalRequest;
use App\Http\Resources\PrintJobResource;
use App\Http\Resources\PrintTerminalResource;
use App\Models\PrintJob;
use App\Models\PrintTerminal;
use App\Services\PrintJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrintTerminalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'terminal_type' => ['nullable', 'string', 'max:30'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PrintTerminal::query()
            ->with([
                'branch:id,code,name',
                'assignedUser:id,name,username,email,is_active',
            ])
            ->withCount([
                'printJobs' => fn ($jobQuery) => $jobQuery->whereIn('status', [
                    PrintJob::STATUS_PENDING,
                    PrintJob::STATUS_CLAIMED,
                    PrintJob::STATUS_FAILED,
                ]),
            ]);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['assigned_user_id'])) {
            $query->where('assigned_user_id', $filters['assigned_user_id']);
        }

        if (!empty($filters['terminal_type'])) {
            $query->where(
                'terminal_type',
                strtoupper($filters['terminal_type']),
            );
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($terminalQuery) use ($search): void {
                $terminalQuery
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('printer_name', 'like', "%{$search}%");
            });
        }

        $terminals = $query
            ->orderBy('branch_id')
            ->orderBy('terminal_type')
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();

        return PrintTerminalResource::collection($terminals)->additional([
            'success' => true,
            'message' => 'Terminales de impresión obtenidas correctamente.',
        ]);
    }

    public function store(
        StorePrintTerminalRequest $request,
    ): JsonResponse {
        $validated = $request->validated();
        $plainToken = PrintTerminal::generatePlainToken();

        $terminal = DB::transaction(function () use (
            $validated,
            $plainToken,
        ): PrintTerminal {
            if ($validated['is_default']) {
                PrintTerminal::query()
                    ->where('branch_id', $validated['branch_id'])
                    ->where('terminal_type', $validated['terminal_type'])
                    ->update([
                        'is_default' => false,
                        'updated_at' => now(),
                    ]);
            }

            $terminal = PrintTerminal::withTrashed()
                ->where('branch_id', $validated['branch_id'])
                ->where('code', $validated['code'])
                ->lockForUpdate()
                ->first();

            if ($terminal) {
                if ($terminal->trashed()) {
                    $terminal->restore();
                }

                $terminal->fill($validated);
            } else {
                $terminal = new PrintTerminal($validated);
            }

            $terminal->setPlainToken($plainToken);
            $terminal->save();

            return $terminal;
        }, 3);

        $terminal->load([
            'branch:id,code,name',
            'assignedUser:id,name,username,email,is_active',
        ]);
        $terminal->loadCount([
            'printJobs' => fn ($query) => $query->whereIn('status', [
                PrintJob::STATUS_PENDING,
                PrintJob::STATUS_CLAIMED,
                PrintJob::STATUS_FAILED,
            ]),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terminal creada correctamente.',
            'data' => new PrintTerminalResource($terminal),
            'plain_token' => $plainToken,
            'token_notice' => 'Guarda este token. Por seguridad no volverá a mostrarse completo.',
        ], 201);
    }

    public function show(PrintTerminal $printTerminal): JsonResponse
    {
        $printTerminal->load([
            'branch:id,code,name',
            'assignedUser:id,name,username,email,is_active',
            'stationAssignments.station:id,branch_id,code,name,station_type,prints_commands',
        ]);
        $printTerminal->loadCount([
            'printJobs' => fn ($query) => $query->whereIn('status', [
                PrintJob::STATUS_PENDING,
                PrintJob::STATUS_CLAIMED,
                PrintJob::STATUS_FAILED,
            ]),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terminal obtenida correctamente.',
            'data' => new PrintTerminalResource($printTerminal),
        ]);
    }

    public function update(
        UpdatePrintTerminalRequest $request,
        PrintTerminal $printTerminal,
    ): JsonResponse {
        $validated = $request->validated();

        $terminal = DB::transaction(function () use (
            $validated,
            $printTerminal,
        ): PrintTerminal {
            $lockedTerminal = PrintTerminal::query()
                ->lockForUpdate()
                ->findOrFail($printTerminal->id);

            $branchId = (int) ($validated['branch_id'] ?? $lockedTerminal->branch_id);
            $terminalType = (string) (
                $validated['terminal_type'] ?? $lockedTerminal->terminal_type
            );
            $isDefault = (bool) (
                $validated['is_default'] ?? $lockedTerminal->is_default
            );

            if ($isDefault) {
                PrintTerminal::query()
                    ->where('branch_id', $branchId)
                    ->where('terminal_type', $terminalType)
                    ->where('id', '!=', $lockedTerminal->id)
                    ->update([
                        'is_default' => false,
                        'updated_at' => now(),
                    ]);
            }

            $lockedTerminal->update($validated);

            return $lockedTerminal->refresh();
        }, 3);

        $terminal->load([
            'branch:id,code,name',
            'assignedUser:id,name,username,email,is_active',
        ]);
        $terminal->loadCount([
            'printJobs' => fn ($query) => $query->whereIn('status', [
                PrintJob::STATUS_PENDING,
                PrintJob::STATUS_CLAIMED,
                PrintJob::STATUS_FAILED,
            ]),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terminal actualizada correctamente.',
            'data' => new PrintTerminalResource($terminal),
        ]);
    }

    public function rotateToken(PrintTerminal $printTerminal): JsonResponse
    {
        $plainToken = PrintTerminal::generatePlainToken();

        $printTerminal->setPlainToken($plainToken);
        $printTerminal->save();

        return response()->json([
            'success' => true,
            'message' => 'Token renovado correctamente.',
            'data' => new PrintTerminalResource($printTerminal->refresh()),
            'plain_token' => $plainToken,
            'token_notice' => 'El token anterior dejó de funcionar.',
        ]);
    }

    public function testJob(
        PrintTerminal $printTerminal,
        PrintJobService $service,
    ): JsonResponse {
        if (!$printTerminal->is_active) {
            throw ValidationException::withMessages([
                'print_terminal' => 'La terminal está inactiva.',
            ]);
        }

        $job = $service->createTestJob($printTerminal);

        return response()->json([
            'success' => true,
            'message' => 'Trabajo de prueba creado correctamente.',
            'data' => new PrintJobResource($job->load('terminal')),
        ], 201);
    }

    public function destroy(PrintTerminal $printTerminal): JsonResponse
    {
        $hasAssignments = $printTerminal
            ->stationAssignments()
            ->where('is_active', true)
            ->exists();

        if ($hasAssignments) {
            throw ValidationException::withMessages([
                'print_terminal' => 'No puedes eliminar una terminal asignada a estaciones.',
            ]);
        }

        $hasPendingJobs = $printTerminal
            ->printJobs()
            ->whereIn('status', [
                PrintJob::STATUS_PENDING,
                PrintJob::STATUS_CLAIMED,
            ])
            ->exists();

        if ($hasPendingJobs) {
            throw ValidationException::withMessages([
                'print_terminal' => 'No puedes eliminar una terminal con trabajos pendientes.',
            ]);
        }

        $printTerminal->update([
            'is_active' => false,
            'auto_print' => false,
        ]);
        $printTerminal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Terminal eliminada correctamente.',
        ]);
    }
}
