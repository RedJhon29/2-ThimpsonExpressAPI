/*====================ENCABEZADO====================
CLASE: Usuario — Entidad del dominio del módulo Identity
ARCHIVO: app/Modules/Identity/Domain/Usuario.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Representa la entidad core.usuarios con sus atributos y validaciones de negocio.
ES PURE: Lógica de dominio, sin importar Laravel, Eloquent, HTTP ni UI.
VINCULADO A: app/Modules/Identity/Application, app/Modules/Identity/Infrastructure
SI SE ALTERA: cambia la estructura de la entidad usuario; afecta todos los módulos que consuman auth
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: Usuario - Entidad del dominio del módulo Identity
 * DETALLES: Representa la entidad core.usuarios con sus atributos y validaciones de negocio.
 *          Es pura lógica de dominio, sin importar Laravel, Eloquent, HTTP ni UI.
 *          Relacionada con: app/Modules/Identity/Application, app/Modules/Identity/Infrastructure
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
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