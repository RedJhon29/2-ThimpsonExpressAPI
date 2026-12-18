<?php

/*====================ENCABEZADO====================
CLASE: AuthUseCase — Caso de uso de autenticación del módulo Identity
ARCHIVO: app/Modules/Identity/Application/AuthUseCase.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Orquesta el proceso completo de autenticación y autorización usando tokens Sanctum. Este use case es el puente entre la presentación (AuthController) y la infraestructura (repositorio de usuarios). Coordina el flujo: validación de credentials → recuperación de usuario → generación de token → retorno de respuesta estructurada.
PURE: Caso de uso application layer, puede importar Domain e Infrastructure, pero Domain nunca importa Application.
VINCULADO A:
  - app/Modules/Identity/Domain/Usuario.php (entidad principal, se usa para verificar credentials y retornar datos de usuario)
  - app/Modules/Identity/Application/AuthLoginDTO.php (objeto de transferencia de datos de entrada)
  - app/Modules/Identity/Domain/UsuarioRepository.php (contrato de repositorio, inyectado por dependecny injection)
  - app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php (implementación concreta inyectada)
  - app/Models/CoreUsuario.php (modelo Eloquent subyacente para queries a core.usuarios)
  - Sanctum (para generación de tokens plainTextToken y expires_at)
  - app.tenant_id (contexto de multi-tenencia que viaja implícito desde el middleware de auth)
SI SE ALTERA: Cambia todo el flujo de autenticación de la API /api/v1/auth/*; afecta login, logout, me endpoint y cualquier recurso que requiera token Sanctum. Es crítico revisar que el password_verify siga usando BCrypt y que el token generado sea el formato correcto. Impacto en RLS: cualquier cambio en cómo se recupera el usuario afecta las políticas rls_roles_tenant en 96 tablas. TODAS las migraciones nuevas deben tener down() implementado.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\UsuarioRepository;

/**
 * ENCABEZADERO: AuthUseCase - Caso de uso de autenticación
 * DETALLES: Orquesta el proceso completo de autenticación y autorización usando tokens Sanctum.
 *          Coordina entre el layer Application y los layers inferiores.
 * ES PURE: Caso de uso application layer, contiene lógica de orquestación pero delega validaciones complejas.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 *
 * Flujo de trabajo:
 * 1. Recibir AuthLoginDTO con email y password
 * 2. Validar que el email existe en core.usuarios (vía repositorio)
 * 3. Verificar password_verify contra hash almacenado en password_hash del modelo CoreUsuario
 * 4. Si es válido, crear token Sanctum para el usuario
 * 5. Retornar {access_token, token_type, expires_at, usuario: {id, nombre, email, rol, tenant_id}}
 *
 * Dependencias cruzadas:
 * - Debe importar desde Domain: Usuario (para el retorno estructurado)
 * - Debe importar desde Infrastructure: UsuarioRepository (para la inyección de dependencia)
 * - Nunca importar HTTP request directamente; recibir DTO ya validado
 */
final class AuthUseCase
{
    public function __construct(
        private readonly UsuarioRepository $repository,
    ) {}

    /**
     * Ejecutar el login de usuario.
     *
     * @param  AuthLoginDTO  $dto  Objeto con email y password (giá validado previamente por FormRequest)
     * @return array Estructura {access_token, token_type, expires_at, usuario}
     *
     * @throws Exception con código 401 si credenciales son inválidas
     *
     * Escenario de error: Si el usuario existe pero el password es incorrecto, lanza excepción 401.
     * Si el usuario no existe (email no registrado), también lanza 401 (no revelar si el email existe o no por seguridad).
     */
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
