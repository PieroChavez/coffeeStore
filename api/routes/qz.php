<?php

use App\Http\Controllers\Api\QzSecurityController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/qz')
    ->group(function (): void {
        /*
         * El certificado es público por diseño: QZ Tray debe obtenerlo
         * antes de establecer la conexión WebSocket firmada.
         */
        Route::get(
            '/certificate',
            [QzSecurityController::class, 'certificate'],
        );

        Route::get(
            '/root-certificate',
            [QzSecurityController::class, 'rootCertificate'],
        );

        Route::middleware('auth:sanctum')
            ->group(function (): void {
                Route::post(
                    '/sign',
                    [QzSecurityController::class, 'sign'],
                );

                Route::get(
                    '/status',
                    [QzSecurityController::class, 'status'],
                );
            });
    });
