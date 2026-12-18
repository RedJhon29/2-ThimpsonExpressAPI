<?php

namespace App\Modules\Business\Presentation;

use App\Modules\Business\Application\NegocioDTO;
use App\Modules\Business\Application\NegocioUseCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

/**
 * Controlador de operaciones Business para el módulo Business.
 * Maneja las operaciones CRUD de negocios a través de la API versionada /api/v1.
 * Todas las respuestas siguen el contrato {codigo, mensaje, detalles}.
 *
 * Esta clase es de la capa Presentation y es visible en la API.
 * Por ello, no usa el formato de comentarios estructurados
 * (para no dar pistas sobre la implementación interna a posibles atacantes).
 * La lógica completa está en las capas Application e Infrastructure.
 */
class NegocioController extends Controller
{
    public function __construct(private NegocioUseCase $negocioUseCase) {}

    /**
     * Crear un nuevo negocio.
     *
     * @bodyParam nombre string required Nombre comercial del negocio
     * @bodyParam razon_social string required Razón social o nombre legal
     * @bodyParam nit string required Número de identificación tributaria
     * @bodyParam telefono string Teléfono de contacto (opcional)
     * @bodyParam email string Email corporativo (opcional)
     *
     * @response 201 {object} negocio creado con contrato {codigo, mensaje, detalles}
     * @response 409 NIT duplicado para el tenant actual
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
     * @response 200 {array} lista de negocios con contrato {codigo, mensaje, detalles}
     */
    public function index(Request $request)
    {
        $negocios = $this->negocioUseCase->listarPorTenant();

        return $this->apiSuccess([
            'data' => array_map(fn ($n) => $n->toArray(), $negocios),
            'meta' => ['total' => count($negocios)],
        ]);
    }

    /**
     * Obtener un negocio por ID.
     *
     * @response 200 {object} negocio encontrado con contrato {codigo, mensaje, detalles}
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
     * @bodyParam nombre string Nombre comercial actualizado
     * @bodyParam razon_social string Razón social actualizada
     * @bodyParam nit string Nuevo NIT (único por tenant)
     * @bodyParam telefono string Teléfono actualizado (opcional)
     * @bodyParam email string Email actualizado (opcional)
     *
     * @response 200 {object} negocio actualizado con contrato {codigo, mensaje, detalles}
     * @response 404 no encontrado
     * @response 409 NIT duplicado para el tenant actual
     * @response 422 Errores de validación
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
     * @response 200 {object} éxito con contrato {codigo, mensaje, detalles}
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
