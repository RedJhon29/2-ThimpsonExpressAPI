/*====================ENCABEZADO====================
CLASE: Negocio — Entidad del dominio del módulo Business
ARCHIVO: app/Modules/Business/Domain/Negocio.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Representa la entidad de negocio con sus atributos esenciales y validaciones de negocio.
Es el núcleo del módulo de negocios de Thimpson Express; cada negocio pertenece a un tenant (inquilino) y opera dentro de las políticas de multi-tenancy.
CONTRACTO: Es la entidad de negocio por excelencia; todas las operaciones CRUD y reportes giran en torno a esta entidad.
VINCULADO A: 
  - app/Modules/Business/Application/NegocioUseCase.php (uso principal: orquestación CRUD)
  - app/Modules/Business/Infrastructure/NegocioEloquentRepository.php (persistencia y recuperación)
  - app/Modules/Business/Domain/NegocioRepository.php (contrato de repositorio, inyección de dependencia)
  - app/Modules/Identity/Domain/Usuario.php (usuario dueño/ representante legal del negocio, via tenant_id)
  - core.inquilinos (tabla de tenants/licencias, relación many-to-one con negocios a través de tenant_id)
  - app.tenant_id (contexto de multi-tenencia que identifica a qué negocio pertenece cada registro)
  - app/Modules/CMS/Application (puede referenciar negocios para formularios y reportes públicos)
SI SE ALTERA: Cambiar la estructura de la entidad negocio afecta:
  - Todas las operaciones CRUD a través de /api/v1/negocios
  - Reportes y formularios en el módulo CMS
  - Relaciones con pedidos/Órdenes (módulo Orders, próxima etapa E02)
  - Validaciones de NIT duplicado (existe validador único por tenant)
  - RLS policies en tabla core.negocios (afecta a 96 tablas con políticas rls_roles_tenant a nivel de esquema)
  - TODAS las migraciones nuevas deben tener down() implementado. Impacto en RLS A/B: cualquier cambio en tenant_id debe revisarse que no rompa el aislamiento CROSS_TENANT_INSERT=BLOQUEADO_OK.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: Negocio - Entidad del dominio del módulo Business
 * DETALLES: Representa la entidad de negocio con sus atributos esenciales y validaciones de negocio.
 * ES PURE: Lógica de dominio pura, sin importar Laravel, Eloquent, HTTP ni UI.
 * Es la entidad raíz del módulo Business en Thimpson Express.
 * Relación con identidad: Cada negocio está asociado a un usuario/tenant a través de tenant_id FK a core.inquilinos.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * 
 * Atributos principales:
 * - id: UUID único identificador del negocio
 * - nombre: Nombre comercial del negocio (ej. "Mi Tienda")
 * - razon_social: Razón social o nombre legal (ej. "Empresa Individual")
 * - nit: Número de identificación tributaria (único por tenant)
 * - telefono: Teléfono de contacto
 * - email: Email de contacto corporativo
 * - tenant_id: FK a core.inquilinos, define qué empresa/usuario posee este negocio
 * - created_at/updated_at: Timestamps auditables
 * 
 * Restricciones de negocio:
 * - El campo NIT debe ser único por tenant (no puede ser el mismo NIT en dos negocios diferentes)
 * - tenant_id es obligatorio para multi-tenancy (no es nullable en nuevo negocio)
 * - La combinación (nombre, tenant_id) debe ser única por negocio
 * 
 * Relaciones cruzadas:
 * - Pertenece a un tenant (via core.inquilinos)
 * - Puede tener muchos pedidos/órdenes (módulo Orders, etapa futura E02-E04)
 * - Puede ser visto/gestionado por usuarios con roles apropiados en el módulo CMS
 * - Los datos de este entidad son base para reports financieros y de operación
 */
final class Negocio
{
    public function __construct(
        public readonly string $id,
        public readonly string $nombre,
        public readonly string $razon_social,
        public readonly string $nit,
        public readonly string $telefono,
        public readonly string $email,
        public readonly ?string $tenant_id,
        public readonly \DateTimeImmutable $created_at,
        public readonly \DateTimeImmutable $updated_at,
    ) {}

    /**
     * Factory method to create a Negocio from array data.
     * Usado por: app/Modules/Business/Application/NegocioUseCase::crear() y NegocioEloquentRepository::save()
     *
     * @param array $data Array asociativo con keys: id, nombre, razon_social, nit, telefono, email, tenant_id, created_at, updated_at
     * @return self Nueva instancia de Negocio
     * 
     * Nota: El ID se genera típicamente con uniqid('neg_', true) en el use case,
     * pero este factory permite reconstruir desde datos de persistencia.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? '',
            nombre: $data['nombre'] ?? '',
            razon_social: $data['razon_social'] ?? '',
            nit: $data['nit'] ?? '',
            telefono: $data['telefono'] ?? '',
            email: $data['email'] ?? '',
            tenant_id: $data['tenant_id'] ?? null,
            created_at: $data['created_at'] ?? new \DateTimeImmutable(),
            updated_at: $data['updated_at'] ?? new \DateTimeImmutable(),
        );
    }

    /**
     * Convert the Negocio to an array representation.
     * Usado por: app/Modules/Business/Application/NegocioUseCase (para retorno) y NegocioController@show/index
     *
     * @return array Arreglo asociativo con los datos del negocio
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'razon_social' => $this->razon_social,
            'nit' => $this->nit,
            'telefono' => $this->telefono,
            'email' => $this->email,
            'tenant_id' => $this->tenant_id,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}