/*====================ENCABEZADO====================
CLASE: AuthUseCase — Caso de uso de autenticación del módulo Identity
ARCHIVO: app/Modules/Identity/Application/AuthUseCase.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Orquesta el login de usuario usando tokens Sanctum.
COORDINA: Entre Domain (Usuario) e Infrastructure (repositorio).
PURE: Use case, sin importar Laravel, Eloquent, HTTP ni UI.
VINCULADO A: app/Modules/Identity/Domain/Usuario.php,
           app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
SI SE ALTERA: cambia el flujo de autenticación; afecta login/logout/refresh
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: AuthUseCase - Caso de uso de autenticación
 * DETALLES: Orquesta el login de usuario usando tokens Sanctum.
 *          Coordina entre Domain (Usuario) e Infrastructure (repositorio).
 *          Pure use case, sin importar Laravel, Eloquent, HTTP ni UI.
 * Relacionado con: app/Modules/Identity/Domain/Usuario.php,
 *                app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
final class AuthUseCase
{
    public function __construct(
        private readonly UsuarioRepository $repository,
    ) {}

    public function execute(AuthLoginDTO $dto): array
    {
        $usuario = $this->repository->findByEmail($dto->email);

        if (! $usuario || ! password_verify($dto->password, $usuario->obtenerHashContrasena())) {
            throw new \Exception('Credenciales inválidas', 401);
        }

        // Generar token Sanctum
        $token = $usuario->crearToken('api');

        return [
            'access_token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->expires_at?->toDateTimeString(),
            'usuario' => $usuario->toArray(),
        ];
    }
}