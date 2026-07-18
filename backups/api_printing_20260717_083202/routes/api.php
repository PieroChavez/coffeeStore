<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\CashAccountController;
use App\Http\Controllers\Api\CashRegisterController;
use App\Http\Controllers\Api\CashSessionController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DiningRoomController;
use App\Http\Controllers\Api\DispatchTicketController;
use App\Http\Controllers\Api\KitchenTicketController;
use App\Http\Controllers\Api\MenuCategoryController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\OperationalMenuController;
use App\Http\Controllers\Api\OperationalTableController;
use App\Http\Controllers\Api\OrderCommandController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PreparationStationController;
use App\Http\Controllers\Api\RestaurantTableController;
use App\Http\Controllers\Api\SaleDocumentController;
use App\Http\Controllers\Api\TableSessionController;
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
                'service' =>
                    'restaurante-pro-api',

                'environment' =>
                    app()->environment(),

                'timezone' =>
                    config('app.timezone'),

                'server_time' =>
                    now()->toIso8601String(),
            ],
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | Autenticación
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')
        ->group(function (): void {
            Route::post(
                '/login',
                [
                    AuthController::class,
                    'login',
                ],
            )->middleware('throttle:5,1');

            Route::middleware(
                'auth:sanctum',
            )->group(function (): void {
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

    Route::middleware(
        'auth:sanctum',
    )->group(function (): void {
        /*
        |--------------------------------------------------------------------------
        | Sucursales
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:branches.view',
        )->group(function (): void {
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

        Route::middleware(
            'permission:branches.manage',
        )->group(function (): void {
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
        | Salones y mesas
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:tables.view',
        )->group(function (): void {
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

            Route::get(
                '/operations/tables',
                [
                    OperationalTableController::class,
                    'index',
                ],
            );
        });

        Route::middleware(
            'permission:tables.manage',
        )->group(function (): void {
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
        | Estaciones
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:stations.view',
        )->group(function (): void {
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

        Route::middleware(
            'permission:stations.manage',
        )->group(function (): void {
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
        | Categorías, productos y carta operativa
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:catalog.view',
        )->group(function (): void {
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

            Route::get(
                '/menu-items',
                [
                    MenuItemController::class,
                    'index',
                ],
            );

            Route::get(
                '/menu-items/{menuItem}',
                [
                    MenuItemController::class,
                    'show',
                ],
            );

            /*
             * Carta disponible para el mozo.
             */
            Route::get(
                '/menu',
                [
                    OperationalMenuController::class,
                    'index',
                ],
            );
        });

        Route::middleware(
            'permission:catalog.manage',
        )->group(function (): void {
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

            Route::post(
                '/menu-items',
                [
                    MenuItemController::class,
                    'store',
                ],
            );

            Route::put(
                '/menu-items/{menuItem}',
                [
                    MenuItemController::class,
                    'update',
                ],
            );

            Route::patch(
                '/menu-items/{menuItem}',
                [
                    MenuItemController::class,
                    'update',
                ],
            );

            Route::delete(
                '/menu-items/{menuItem}',
                [
                    MenuItemController::class,
                    'destroy',
                ],
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Atención y comandas
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:orders.view',
        )->group(function (): void {
            Route::get(
                '/table-sessions',
                [
                    TableSessionController::class,
                    'index',
                ],
            );

            Route::get(
                '/table-sessions/{tableSession}',
                [
                    TableSessionController::class,
                    'show',
                ],
            );
        });

        Route::middleware(
            'permission:orders.create',
        )->group(function (): void {
            Route::post(
                '/table-sessions',
                [
                    TableSessionController::class,
                    'store',
                ],
            );

            Route::post(
                '/table-sessions/{tableSession}/commands',
                [
                    OrderCommandController::class,
                    'store',
                ],
            );
        });

        Route::middleware(
            'permission:orders.update',
        )->group(function (): void {
            Route::post(
                '/table-sessions/{tableSession}/request-bill',
                [
                    TableSessionController::class,
                    'requestBill',
                ],
            );

            Route::post(
                '/waiter/tickets/{preparationTicket}/deliver',
                [
                    DispatchTicketController::class,
                    'deliver',
                ],
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Cocina KDS
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:kitchen.view',
        )->group(function (): void {
            Route::get(
                '/kitchen/tickets',
                [
                    KitchenTicketController::class,
                    'index',
                ],
            );
        });

        Route::middleware(
            'permission:kitchen.manage',
        )->group(function (): void {
            Route::post(
                '/kitchen/tickets/{preparationTicket}/accept',
                [
                    KitchenTicketController::class,
                    'accept',
                ],
            );

            Route::post(
                '/kitchen/tickets/{preparationTicket}/start',
                [
                    KitchenTicketController::class,
                    'start',
                ],
            );

            Route::post(
                '/kitchen/tickets/{preparationTicket}/ready',
                [
                    KitchenTicketController::class,
                    'ready',
                ],
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Despacho y entrega
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:dispatch.view',
        )->group(function (): void {
            Route::get(
                '/dispatch/tickets',
                [
                    DispatchTicketController::class,
                    'index',
                ],
            );
        });

        Route::middleware(
            'permission:dispatch.manage',
        )->group(function (): void {
            Route::post(
                '/dispatch/tickets/{preparationTicket}/dispatch',
                [
                    DispatchTicketController::class,
                    'dispatch',
                ],
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Clientes
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:customers.view',
        )->group(function (): void {
            Route::get(
                '/customers',
                [
                    CustomerController::class,
                    'index',
                ],
            );

            Route::get(
                '/customers/{customer}',
                [
                    CustomerController::class,
                    'show',
                ],
            );
        });

        Route::middleware(
            'permission:customers.manage',
        )->group(function (): void {
            Route::post(
                '/customers',
                [
                    CustomerController::class,
                    'store',
                ],
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Caja, pagos y cobro
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:cash.view',
        )->group(function (): void {
            Route::get(
                '/cash-registers',
                [
                    CashRegisterController::class,
                    'index',
                ],
            );

            Route::get(
                '/cash-sessions/current',
                [
                    CashSessionController::class,
                    'current',
                ],
            );

            Route::get(
                '/cash/accounts/pending',
                [
                    CashAccountController::class,
                    'pending',
                ],
            );

            Route::get(
                '/payment-methods',
                [
                    PaymentMethodController::class,
                    'index',
                ],
            );
        });

        Route::middleware(
            'permission:cash.open',
        )->group(function (): void {
            Route::post(
                '/cash-sessions/open',
                [
                    CashSessionController::class,
                    'open',
                ],
            );
        });

        Route::middleware(
            'permission:cash.close',
        )->group(function (): void {
            Route::post(
                '/cash-sessions/{cashSession}/close',
                [
                    CashSessionController::class,
                    'close',
                ],
            );
        });

        Route::middleware([
            'permission:payments.create',
            'permission:documents.issue',
        ])->group(function (): void {
            Route::post(
                '/table-sessions/{tableSession}/checkout',
                [
                    CheckoutController::class,
                    'store',
                ],
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Comprobantes
        |--------------------------------------------------------------------------
        */

        Route::middleware(
            'permission:documents.view',
        )->group(function (): void {
            Route::get(
                '/sale-documents',
                [
                    SaleDocumentController::class,
                    'index',
                ],
            );

            Route::get(
                '/sale-documents/{saleDocument}',
                [
                    SaleDocumentController::class,
                    'show',
                ],
            );
        });
    });
});