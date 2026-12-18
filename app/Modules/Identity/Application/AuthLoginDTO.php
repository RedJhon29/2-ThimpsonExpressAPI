/*====================ENCABEZADO====================
CLASE: AuthLoginDTO — DTO para login de autenticación del módulo Identity
ARCHIVO: app/Modules/Identity/Application/AuthLoginDTO.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Objeto de transferencia de datos para la solicitud de login.
RECIBE: credentials y los valida contra la entidad Usuario.
PURE: DTO, sin importar Laravel, Eloquent, HTTP ni UI.
VINCULADO A: app/Modules/Identity/Application/AuthUseCase.php
SI SE ALTERA: cambia la estructura de la solicitud de login; afecta validador y controlador
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: AuthLoginDTO - DTO para login de autenticación
 * DETALLES: Objeto de transferencia de datos para la solicitud de login.
 *          Recibe credentials y los valida contra la entidad Usuario.
 *          Pure DTO, sin importar Laravel, Eloquent, HTTP ni UI.
 * Relacionado con: app/Modules/Identity/Application, app/Modules/Identity/Infrastructure
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
final class AuthLoginDTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            email: $data['email'] ?? '',
            password: $data['password'] ?? '',
        );
    }

    public function toArray(): array
    {
        return [
            'email' => $this->email,
            'password' => $this->password,
        ];
    }
}