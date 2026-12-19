<?php

use App\Modules\Orders\Application\NegocioUseCase;

/*====================ENCABEZADO====================
CLASE: PedidoControlador - Controlador presentation del módulo Orders
ARCHIVO: app/Modules/Orders/Presentation/PedidoController.php
=====================DETALLES=====================
OBJETO: Controlador de operaciones Orders para la API versionada /api/v1.
Maneja el CRUD de órdenes y el flujo de idempotencia. Todas las respuestas
siguen el contrato {codigo, mensaje, detalles}.
ESTA CLASE ES de la capa Presentation y es visible en la API.
Por ello, no usa el formato de comentarios estructurados
(para no dar pistas sobre la implementación interna a posibles atacantes).
La lógica completa está en las capas Domain, Application e Infrastructure.
=====================CUERPO=====================*/
class PedidoController
{
    public function __construct(private NegocioUseCase $negocioUseCase) {}

    /**
     * Crear una nueva orden.
     *
     * @bodyParam usuario_id string required ID del usuario que compra
     * @bodyParam negocio_id string required ID del negocio vendedor
     * @bodyParam idempotency_key string required Key de idempotencia (única por usuario)
     * @bodyParam servicio_id string ID opcional del servicio
     *
     * @response 201 {object} orden creada con contrato {codigo, mensaje, detalles}
     * @response 409 idempotency key ya fue usada (order existente)
     * @response 422 Errores de validación
     */
    public function store(Request $request)
    {
        try {
            $data = $request->only([
                'usuario_id', 'negocio_id', 'idempotency_key', 'servicio_id',
            ]);
        } catch (Exception $e) {
            return $this->validationError($e->getMessage(), 422);
        }

        try {
            $result = $this->negocioUseCase->crear(
                $data['usuario_id'],
                $data['negocio_id'],
                $data['idempotency_key'],
                $data['servicio_id'] ?? null
            );
        } catch (Exception $e) {
            return $this->apiError($e->getMessage(), 409);
        }

        return $this->apiCreated($result, 'Orden creada correctamente');
    }

    /**
     * Listar pedidos por usuario.
     *
     * @response 200 {array} lista de órdenes con contrato {codigo, mensaje, detalles}
     */
    public function listByUser(Request $request)
    {
        $usuarioId = $request->user()->id; // Obtiene el usuario autenticado

        $pedidos = $this->negocioUseCase->listByUser($usuarioId);

        return $this->apiSuccess([
            'data' => array_map(function ($p) {
                return $p->toArray();
            }, $pedidos->values()),
            'meta' => ['total' => $pedidos->count()],
        ]);
    }

    /**
     * Listar pedidos por negocio.
     *
     * @response 200 {array} lista de órdenes con contrato {codigo, mensaje, detalles}
     */
    public function listByBusiness(Request $request, string $negocioId)
    {
        $pedidos = $this->negocioUseCase->listByBusiness($negocioId);

        return $this->apiSuccess([
            'data' => array_map(function ($p) {
                return $p->toArray();
            }, $pedidos->values()),
            'meta' => ['total' => $pedidos->count()],
        ]);
    }

    private function apiSuccess($data, $code = 200)
    {
        return response()->json([
            'codigo' => $code,
            'mensaje' => 'OK',
            'detalles' => $data,
        ], $code);
    }

    private function apiError($mensaje, $code)
    {
        return response()->json([
            'codigo' => $code,
            'mensaje' => $mensaje,
            'detalles' => null,
        ], $code);
    }

    private function validationError($mensaje)
    {
        return response()->json([
            'codigo' => 422,
            'mensaje' => 'Errores de validación',
            'detalles' => [$mensaje],
        ], 422);
    }

    private function apiCreated($data, $mensaje = 'Recurso creado', $code = 201)
    {
        return response()->json([
            'codigo' => $code,
            'mensaje' => $mensaje,
            'detalles' => $data,
        ], $code);
    }
}
