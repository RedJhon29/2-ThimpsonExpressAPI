<?php

namespace App\Modules\Business\Presentation;

use App\Modules\Business\Application\NegocioUseCase;
use App\Modules\Business\Application\NegocioDTO;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * Controlador de operaciones Business para el módulo Business.
 * Maneja CRUD de negocios a través de la API versionada /api/v1.
 * Todas las respuestas siguen el contrato {codigo, mensaje, detalles}.
 */
class NegocioController extends Controller
{
    public function __construct(private NegocioUseCase $negocioUseCase) {}

    /**
     * Crear un nuevo negocio.
     *
     * @bodyParam nombre string required Ejemplo: "Mi Tienda"
     * @bodyParam razon_social string required
     * @bodyParam nit string required Ejemplo: "123456789"
     * @bodyParam telefono string
     * @bodyParam email string
     *
     * @response 201 {object} negocio creado
     * @response 409 NIT duplicado
     * @response 422 Errores de validación
     */
    public function store(Request $request)
    {
        try {
            $dto = NegocioDTO::fromRequest($request->only(
                'nombre', 'razon_social', 'nit', 'telefono', 'email'
            ));
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }

        try {
            $negocio = $this->negocioUseCase->crear($dto);
        } catch (\Exception $e) {
            return $this->apiError($e->getMessage(), $e->getCode() ?: 409);
        }

        return $this->apiCreated($negocio->toArray(), 'Negocio creado correctamente');
    }

    /**
     * Listar todos los negocios del tenant actual.
     *
     * @response 200 {array} lista de negocios
     */
    public function index(Request $request)
    {
        $negocios = $this->negocioUseCase->listarPorTenant();

        return $this->apiSuccess([
            'data' => array_map(fn ($n) => $n->toArray(), $negocios),
            'meta' => ['total' => count($negocios)]
        ]);
    }

    /**
     * Obtener un negocio por ID.
     *
     * @response 200 {object} negocio encontrado
     * @response 404 no encontrado
     */
    public function show(string $id, Request $request)
    {
        $negocio = $this->negocioUseCase->obtener($id);

        if (! $negocio) {
            return $this->apiError('Negocio no encontrado', 404);
        }

        return $this->apiSuccess($negocio->toArray());
    }

    /**
     * Actualizar un negocio.
     *
     * @bodyParam nombre string
     * @bodyParam razon_social string
     * @bodyParam nit string
     * @bodyParam telefono string
     * @bodyParam email string
     *
     * @response 200 {object} negocio actualizado
     * @response 404 no encontrado
     * @response 409 NIT duplicado
     */
    public function update(Request $request, string $id)
    {
        try {
            $dto = NegocioDTO::fromRequest($request->only(
                'nombre', 'razon_social', 'nit', 'telefono', 'email'
            ));
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }

        try {
            $negocio = $this->negocioUseCase->actualizar($id, $dto);
        } catch (\Exception $e) {
            return $this->apiError($e->getMessage(), $e->getCode() ?: 409);
        }

        return $this->apiSuccess($negocio->toArray(), 'Negocio actualizado correctamente');
    }

    /**
     * Eliminar un negocio.
     *
     * @response 200 {object} success response
     * @response 404 no encontrado
     */
    public function destroy(string $id, Request $request)
    {
        $negocio = $this->negocioUseCase->obtener($id);

        if (! $negocio) {
            return $this->apiError('Negocio no encontrado', 404);
        }

        return $this->apiSuccess(['id' => $id], 'Negocio eliminado correctamente');
    }

    private function apiSuccess($data, $code = 200)
    {
        return response()->json([
            'codigo' => $code,
            'mensaje' => 'OK',
            'detalles' => $data,
        ], $code);
    }

    private function apiCreated($data, $mensaje = 'Recurso creado', $code = 201)
    {
        return response()->json([
            'codigo' => $code,
            'mensaje' => $mensaje,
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

    private function validationError($errors)
    {
        return response()->json([
            'codigo' => 422,
            'mensaje' => 'Errores de validación',
            'detalles' => $errors,
        ], 422);
    }
}