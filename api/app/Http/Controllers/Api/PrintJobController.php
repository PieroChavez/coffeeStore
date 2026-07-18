<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PrintJobResource;
use App\Models\PrintJob;
use App\Services\PrintJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PrintJobController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'print_terminal_id' => [
                'nullable',
                'integer',
                'exists:print_terminals,id',
            ],
            'job_type' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:30'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = PrintJob::query()->with(
            'terminal:id,code,name,printer_name,paper_width_mm',
        );

        foreach (['branch_id', 'print_terminal_id'] as $field) {
            if (!empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (!empty($filters['job_type'])) {
            $query->where('job_type', strtoupper($filters['job_type']));
        }

        if (!empty($filters['status'])) {
            $query->where('status', strtoupper($filters['status']));
        }

        $jobs = $query
            ->latest('id')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();

        return PrintJobResource::collection($jobs)->additional([
            'success' => true,
            'message' => 'Trabajos de impresión obtenidos correctamente.',
        ]);
    }

    public function show(PrintJob $printJob): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Trabajo obtenido correctamente.',
            'data' => new PrintJobResource(
                $printJob->load('terminal'),
            ),
        ]);
    }

    public function retry(
        PrintJob $printJob,
        PrintJobService $service,
    ): JsonResponse {
        $job = $service->retry($printJob);

        return response()->json([
            'success' => true,
            'message' => 'Trabajo enviado nuevamente a la cola.',
            'data' => new PrintJobResource($job),
        ]);
    }
}
