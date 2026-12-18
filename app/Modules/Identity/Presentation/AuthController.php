<?php

namespace App\Modules\Identity\Presentation;

use App\Modules\Identity\Application\AuthLoginDTO;
use App\Modules\Identity\Application\AuthUseCase;

/**
 * Controlador de autenticación para el módulo Identity.
 * Maneja login, logout y obtención de usuario actual usando Sanctum.
 * Todas las respuestas siguen el contrato {codigo, mensaje, detalles}.
 *
 * Esta clase es de la capa Presentation y es visible en la API.
 * Por ello, no usa el formato de comentarios estructurados
 * (para no dar pistas sobre la implementación interna a posibles atacantes).
 * La lógica completa está en las capas Domain, Application e Infrastructure.
 */
class AuthController extends Controller
{
    public function __construct(private AuthUseCase $authUseCase) {}

    /**
     * Iniciar sesión y obtener token Sanctum.
     *
     * @bodyParam email string required Ejemplo: "usuario@test.com"
     * @bodyParam password string required
     *
     * @response 200 {object} login response with contract {codigo, mensaje, detalles}
     * @response 401 credenciales inválidas
     */
    public function login(Request $request)
    {
        try {
            $dto = AuthLoginDTO::fromRequest($request->only('email', 'password'));
        } catch (\Exception $e) {
            return $this->validationError($e->getMessage(), 422);
        }

        try {
            $result = $this->authUseCase->execute($dto);
        } catch (\Exception $e) {
            return $this->apiError($e->getMessage(), 401);
        }

        return $this->apiSuccess($result['access_token'], $result['usuario']);
    }

    /**
     * Cerrar sesión (invalidate token).
     *
     * @response 200 {object} success response with contract {codigo, mensaje, detalles}
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->apiSuccess('Sesión cerrada correctamente');
    }

    /**
     * Obtener usuario actual.
     *
     * @response 200 {object} usuario data with contract {codigo, mensaje, detalles}
     */
    public function me(Request $request)
    {
        return $this->apiSuccess($request->user());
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
}
