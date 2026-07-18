<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\QzSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class QzSecurityController extends Controller
{
    public function certificate(
        QzSecurityService $security,
    ): Response {
        return response(
            $security->certificate(),
            200,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
            ],
        );
    }

    public function rootCertificate(
        QzSecurityService $security,
    ): Response {
        return response(
            $security->certificate(),
            200,
            [
                'Content-Type' => 'application/x-x509-ca-cert',
                'Content-Disposition' => 'attachment; filename="restaurante-pro-qz-root.crt"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ],
        );
    }

    public function sign(
        Request $request,
        QzSecurityService $security,
    ): Response {
        $validated = $request->validate([
            'request' => [
                'required',
                'string',
                'max:1000000',
            ],
        ]);

        return response(
            $security->sign($validated['request']),
            200,
            [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
            ],
        );
    }

    public function status(
        QzSecurityService $security,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Firma digital de QZ Tray configurada correctamente.',
            'data' => [
                'algorithm' => 'SHA512',
                'certificate' => $security->certificateInfo(),
            ],
        ]);
    }
}
