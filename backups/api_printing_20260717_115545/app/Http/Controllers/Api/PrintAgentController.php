<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Printing\FailPrintJobRequest;
use App\Http\Resources\PrintJobResource;
use App\Http\Resources\PrintTerminalResource;
use App\Models\PrintJob;
use App\Models\PrintTerminal;
use App\Services\PrintJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrintAgentController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $terminal = $this->terminal($request);

        return response()->json([
            'success' => true,
            'message' => 'Terminal autenticada correctamente.',
            'data' => new PrintTerminalResource($terminal->load([
                'branch:id,code,name',
                'assignedUser:id,name,username,email,is_active',
            ])),
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $terminal = $this->terminal($request);

        $terminal->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
            'last_user_agent' => mb_substr(
                (string) $request->userAgent(),
                0,
                500,
            ),
        ])->saveQuietly();

        return response()->json([
            'success' => true,
            'message' => 'Terminal conectada.',
            'data' => [
                'terminal_id' => $terminal->id,
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    public function claim(
        Request $request,
        PrintJobService $service,
    ): JsonResponse {
        $job = $service->claimNext($this->terminal($request));

        return response()->json([
            'success' => true,
            'message' => $job
                ? 'Trabajo reservado correctamente.'
                : 'No hay trabajos pendientes.',
            'data' => $job ? new PrintJobResource($job) : null,
        ]);
    }

    public function sent(
        Request $request,
        PrintJob $printJob,
        PrintJobService $service,
    ): JsonResponse {
        $validated = $request->validate([
            'claim_token' => ['required', 'uuid'],
        ]);

        $job = $service->markSent(
            $this->terminal($request),
            $printJob,
            $validated['claim_token'],
        );

        return response()->json([
            'success' => true,
            'message' => 'Impresión confirmada correctamente.',
            'data' => new PrintJobResource($job),
        ]);
    }

    public function failed(
        FailPrintJobRequest $request,
        PrintJob $printJob,
        PrintJobService $service,
    ): JsonResponse {
        $validated = $request->validated();

        $job = $service->markFailed(
            $this->terminal($request),
            $printJob,
            $validated['claim_token'],
            $validated['error_message'],
        );

        return response()->json([
            'success' => true,
            'message' => $job->status === PrintJob::STATUS_FAILED
                ? 'Trabajo marcado como fallido definitivamente.'
                : 'Fallo registrado; el trabajo se reintentará.',
            'data' => new PrintJobResource($job),
        ]);
    }

    private function terminal(Request $request): PrintTerminal
    {
        /** @var PrintTerminal $terminal */
        $terminal = $request->attributes->get('print_terminal');

        return $terminal;
    }
}
