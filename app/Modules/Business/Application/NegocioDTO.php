/*====================ENCABEZADO====================
CLASE: NegocioDTO — DTO para módulo Business
ARCHIVO: app/Modules/Business/Application/NegocioDTO.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Objeto de transferencia de datos para operaciones de negocio.
RECIBE: datos de negocio y los estructura para el caso de uso.
PURE: DTO, sin importar Laravel, Eloquent, HTTP ni UI.
VINCULADO A: app/Modules/Business/Application/NegocioUseCase.php
SI SE ALTERA: cambia la estructura de los datos de negocio; afecta DTO y controlador
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: NegocioDTO - DTO para el módulo Business
 * DETALLES: Objeto de transferencia de datos para operaciones de negocio.
 *          Pure DTO, sin importar Laravel, Eloquent, HTTP ni UI.
 * Relacionado con: app/Modules/Business/Domain/Negocio.php,
 *                app/Modules/Business/Application/NegocioUseCase.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
final class NegocioDTO
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $razon_social,
        public readonly string $nit,
        public readonly string $telefono,
        public readonly string $email,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            nombre: $data['nombre'] ?? '',
            razon_social: $data['razon_social'] ?? '',
            nit: $data['nit'] ?? '',
            telefono: $data['telefono'] ?? '',
            email: $data['email'] ?? '',
        );
    }

    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'razon_social' => $this->razon_social,
            'nit' => $this->nit,
            'telefono' => $this->telefono,
            'email' => $this->email,
        ];
    }
}