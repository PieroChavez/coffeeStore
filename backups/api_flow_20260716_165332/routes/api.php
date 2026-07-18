<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\DiningRoomController;
use App\Http\Controllers\Api\MenuCategoryController;
use App\Http\Controllers\Api\PreparationStationController;
use App\Http\Controllers\Api\RestaurantTableController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | Estado de la API
    |--------------------------------------------------------------------------
    */

    Route::get('/health', function () {
        return response()->json([
            'success' => true,

            'message' =>
                'API de Restaurante Pro funcionando correctamente.',

            'data' => [
                'service' => 'restaurante-pro-api',
                'environment' => app()->environment(),
                'timezone' => config('app.timezone'),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | Autenticación
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->group(function (): void {
        Route::post(
            '/login',
            [
                AuthController::class,
                'login',
            ],
        )->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')
            ->group(function (): void {
                Route::get(
                    '/me',
                    [
                        AuthController::class,
                        'me',
                    ],
                );

                Route::post(
                    '/logout',
                    [
                        AuthController::class,
                        'logout',
                    ],
                );

                Route::post(
                    '/logout-all',
                    [
                        AuthController::class,
                        'logoutAll',
                    ],
                );
            });
    });

    /*
    |--------------------------------------------------------------------------
    | Rutas autenticadas
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')
        ->group(function (): void {
            /*
            |--------------------------------------------------------------------------
            | Sucursales: lectura
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:branches.view')
                ->group(function (): void {
                    Route::get(
                        '/branches',
                        [
                            BranchController::class,
                            'index',
                        ],
                    );

                    Route::get(
                        '/branches/{branch}',
                        [
                            BranchController::class,
                            'show',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Sucursales: administración
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:branches.manage')
                ->group(function (): void {
                    Route::post(
                        '/branches',
                        [
                            BranchController::class,
                            'store',
                        ],
                    );

                    Route::put(
                        '/branches/{branch}',
                        [
                            BranchController::class,
                            'update',
                        ],
                    );

                    Route::patch(
                        '/branches/{branch}',
                        [
                            BranchController::class,
                            'update',
                        ],
                    );

                    Route::delete(
                        '/branches/{branch}',
                        [
                            BranchController::class,
                            'destroy',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Salones y mesas: lectura
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:tables.view')
                ->group(function (): void {
                    Route::get(
                        '/dining-rooms',
                        [
                            DiningRoomController::class,
                            'index',
                        ],
                    );

                    Route::get(
                        '/dining-rooms/{diningRoom}',
                        [
                            DiningRoomController::class,
                            'show',
                        ],
                    );

                    Route::get(
                        '/restaurant-tables',
                        [
                            RestaurantTableController::class,
                            'index',
                        ],
                    );

                    Route::get(
                        '/restaurant-tables/{restaurantTable}',
                        [
                            RestaurantTableController::class,
                            'show',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Salones y mesas: administración
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:tables.manage')
                ->group(function (): void {
                    Route::post(
                        '/dining-rooms',
                        [
                            DiningRoomController::class,
                            'store',
                        ],
                    );

                    Route::put(
                        '/dining-rooms/{diningRoom}',
                        [
                            DiningRoomController::class,
                            'update',
                        ],
                    );

                    Route::patch(
                        '/dining-rooms/{diningRoom}',
                        [
                            DiningRoomController::class,
                            'update',
                        ],
                    );

                    Route::delete(
                        '/dining-rooms/{diningRoom}',
                        [
                            DiningRoomController::class,
                            'destroy',
                        ],
                    );

                    Route::post(
                        '/restaurant-tables',
                        [
                            RestaurantTableController::class,
                            'store',
                        ],
                    );

                    Route::put(
                        '/restaurant-tables/{restaurantTable}',
                        [
                            RestaurantTableController::class,
                            'update',
                        ],
                    );

                    Route::patch(
                        '/restaurant-tables/{restaurantTable}',
                        [
                            RestaurantTableController::class,
                            'update',
                        ],
                    );

                    Route::delete(
                        '/restaurant-tables/{restaurantTable}',
                        [
                            RestaurantTableController::class,
                            'destroy',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Estaciones de preparación: lectura
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:stations.view')
                ->group(function (): void {
                    Route::get(
                        '/preparation-stations',
                        [
                            PreparationStationController::class,
                            'index',
                        ],
                    );

                    Route::get(
                        '/preparation-stations/{preparationStation}',
                        [
                            PreparationStationController::class,
                            'show',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Estaciones de preparación: administración
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:stations.manage')
                ->group(function (): void {
                    Route::post(
                        '/preparation-stations',
                        [
                            PreparationStationController::class,
                            'store',
                        ],
                    );

                    Route::put(
                        '/preparation-stations/{preparationStation}',
                        [
                            PreparationStationController::class,
                            'update',
                        ],
                    );

                    Route::patch(
                        '/preparation-stations/{preparationStation}',
                        [
                            PreparationStationController::class,
                            'update',
                        ],
                    );

                    Route::delete(
                        '/preparation-stations/{preparationStation}',
                        [
                            PreparationStationController::class,
                            'destroy',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Categorías del menú: lectura
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:catalog.view')
                ->group(function (): void {
                    Route::get(
                        '/menu-categories',
                        [
                            MenuCategoryController::class,
                            'index',
                        ],
                    );

                    Route::get(
                        '/menu-categories/{menuCategory}',
                        [
                            MenuCategoryController::class,
                            'show',
                        ],
                    );
                });

            /*
            |--------------------------------------------------------------------------
            | Categorías del menú: administración
            |--------------------------------------------------------------------------
            */

            Route::middleware('permission:catalog.manage')
                ->group(function (): void {
                    Route::post(
                        '/menu-categories',
                        [
                            MenuCategoryController::class,
                            'store',
                        ],
                    );

                    Route::put(
                        '/menu-categories/{menuCategory}',
                        [
                            MenuCategoryController::class,
                            'update',
                        ],
                    );

                    Route::patch(
                        '/menu-categories/{menuCategory}',
                        [
                            MenuCategoryController::class,
                            'update',
                        ],
                    );

                    Route::delete(
                        '/menu-categories/{menuCategory}',
                        [
                            MenuCategoryController::class,
                            'destroy',
                        ],
                    );
                });
        });
});