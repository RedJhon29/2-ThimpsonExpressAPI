/*====================ENCABEZADO====================
CLASE: Negocio — Entidad del dominio del módulo Business
ARCHIVO: app/Modules/Business/Domain/Negocio.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Representa la entidad de negocio con sus atributos y validaciones.
ES PURE: Lógica de dominio, sin importar Laravel, Eloquent, HTTP ni UI.
VINCULADO A: core.inquilinos (tenant), app/Modules/Business/Application,
           app/Modules/Business/Infrastructure
SI SE ALTERA: cambia la estructura de la entidad negocio; afecta CRUD y reportes
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: Negocio - Entidad del dominio del módulo Business
 * DETALLES: Representa la entidad de negocio con sus atributos y validaciones.
 *          Lógica pura de dominio, sin importar Laravel, Eloquent, HTTP ni UI.
 *          Relacionada con: core.inquilinos (tenant), app/Modules/Business/Application,
 *          app/Modules/Business/Infrastructure
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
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