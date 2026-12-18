/*====================ENCABEZADO====================
CLASE: Usuario — Entidad del dominio del módulo Identity
ARCHIVO: app/Modules/Identity/Domain/Usuario.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Representa la entidad core.usuarios (aunque la tabla real es core.usuarios, no app.users) con sus atributos esenciales y validaciones de negocio. Es la entidad raíz de la identidad del sistema Thimpson Express.
CONTRACTO: Es la entidad de identidad por excelencia; todas las operaciones de autenticación y autorización giran en torno a esta entidad. Nunca debe ser instanciada directamente desde capas externas a Domain; su uso está restringido a Application layer mediante el repositorio y a Infrastructure mediante el modelo Eloquent CoreUsuario.
VINCULADO A: 
  - app/Modules/Identity/Application/AuthUseCase.php (uso principal: autenticación login/logout)
  - app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php (persistencia y recuperación)
  - app/Models/CoreUsuario.php (mapeo Eloquent a base de datos core.usuarios)
  - core.usuarios (tabla base de datos E01, esquema core)
  - app.tenant_id (identificador de multi-tenencia, FK a core.inquilinos)
  - app/Modules/Business/Application/NegocioUseCase.php (puede referenciar usuario dueño de un negocio)
SI SE ALTERA: Cambia la estructura de la entidad usuario; afecta TODAS las operaciones de auth, todas las transacciones de negocio que requieran identidad, y todos los reports de actividad de usuario. Requiere revisar RLS policies en 96 tablas con políticas rls_roles_tenant. TODAS las migraciones nuevas deben tener down() implementado. Impacto en RLS A/B: CROSS_TENANT_INSERT=BLOQUEADO_OK.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: Usuario - Entidad del dominio del módulo Identity
 * DETALLES: Representa la entidad core.usuarios con sus atributos esenciales y validaciones de negocio.
 * ES PURE: Lógica de dominio pura, sin importar Laravel, Eloquent, HTTP ni UI.
 * Esta entidad es la identidad del sistema Thimpson Express.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * NOTA: A diferencia de la tabla app.users (que no existe en E01), la identidad vive en core.usuarios.
 * Relación inversa: Un usuario puede estar asociado a múltiples negocios a través de core.inquilinos.
 */
final class Usuario
{
    public function __construct(
        public readonly string $id,
        public readonly string $nombre,
        public readonly string $email,
        public readonly string $telefono,
        public readonly string $rol,
        public readonly ?string $tenant_id,
        public readonly \DateTimeImmutable $created_at,
        public readonly \DateTimeImmutable $updated_at,
    ) {}

    /**
     * Factory method to create a Usuario from array data.
     * Usado por: app/Modules/Identity/Application/AuthUseCase.php y app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
     *
     * @param array $data Array asociativo con keys: id, nombre, email, telefono, rol, tenant_id, created_at, updated_at
     * @return self Nueva instancia de Usuario
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? '',
            nombre: $data['nombre'] ?? '',
            email: $data['email'] ?? '',
            telefono: $data['telefono'] ?? '',
            rol: $data['rol'] ?? 'usuario',
            tenant_id: $data['tenant_id'] ?? null,
            created_at: $data['created_at'] ?? new \DateTimeImmutable(),
            updated_at: $data['updated_at'] ?? new \DateTimeImmutable(),
        );
    }

    /**
     * Convert the Usuario to an array representation.
     * Usado por: app/Modules/Identity/Application/AuthUseCase.php (para retornar datos al controlador)
     *
     * @return array Arreglo asociativo con los datos del usuario
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'rol' => $this->rol,
            'tenant_id' => $this->tenant_id,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}