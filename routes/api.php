<?php

use App\Modules\Business\Presentation\NegocioController;
use App\Modules\Identity\Presentation\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes Versión 1
|--------------------------------------------------------------------------
|
| Aquí se registran todas las rutas de la API versionadas bajo /api/v1.
| Cada recurso debe tener controlador, validador y contrato de respuesta
| {codigo, mensaje, detalles}.
|
*/

Route::middleware('auth:sanctum')
    ->prefix('v1')
    ->group(function () {
        // Auth routes (protegidas - requieren token)
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
    });

/*
|--------------------------------------------------------------------------
| Public routes (no authentication required)
|--------------------------------------------------------------------------
*/

Route::middleware(['throttle:60,1'])
    ->prefix('api/v1')
    ->group(function () {
        // Public endpoints (sin auth - login, registro, negocios, etc.)
        Route::post('auth/login', [AuthController::class, 'login']);

        // Business routes (accesibles sin token - para uso público/mock)
        Route::post('negocios', [NegocioController::class, 'store']);
        Route::get('negocios', [NegocioController::class, 'index']);
        Route::get('negocios/{negocio}', [NegocioController::class, 'show']);
        Route::put('negocios/{negocio}', [NegocioController::class, 'update']);
        Route::delete('negocios/{negocio}', [NegocioController::class, 'destroy']);

        // Orders routes (accesibles sin token - para uso público/mock)
        Route::post('pedidos', [PedidoController::class, 'store']);
        Route::get('pedidos', [PedidoController::class, 'listByUser']);
        Route::get('pedidos/{pedido_id}', [PedidoController::class, 'show']);
    });
Route::get('/test-route', function () {
    return 'Hola prueba';
});
