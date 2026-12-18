/*====================ENCABEZADO====================
CLASE: AuthLoginDTO — DTO para solicitud de login del módulo Identity
ARCHIVO: app/Modules/Identity/Application/AuthLoginDTO.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Objeto de transferencia de datos (DTO) que encapsula las credentials de login que llegan desde el cliente HTTP. Este DTO es validado por AuthLoginRequest (FormRequest) antes de llegar a este use case. Contiene únicamente los campos necesarios para la autenticación y nada más, siguiendo el principio de mínima exposición.
PURE: DTO application layer, pura transferencia de datos, sin lógica de negocio.
VINCULADO A: 
  - app/Modules/Identity/Application/AuthUseCase.php (es el principal consumidor; recibe este DTO y lo pasa a execute())
  - app/Modules/Identity/Presentation/AuthController.php (lo recibe del request HTTP vía route binding)
  - app/Modules/Identity/Application/AuthUseCase::execute() (firma: execute(AuthLoginDTO $dto): array)
  - Validación previa por: FormRequest (no mostrado aquí, pero referenciado en la cadena de middleware)
SI SE ALTERA: Cambiar la estructura de este DTO requiere actualizar tanto el FormRequest de validación como el AuthUseCase::execute() y posiblemente el AuthController@login. Cualquier campo nuevo debe añadirse también a la tabla core.usuarios si forma parte del perfil de usuario extendido. Rompería el contrato de la ruta POST /api/v1/auth/login si se cambia el nombre o tipo de campos.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: AuthLoginDTO - DTO para solicitud de login
 * DETALLES: Objeto de transferencia de datos que encapsula email y password para la operación de login.
 * ES PURE: DTO puro, no contiene lógica alguna, solo datos.
 * Es el contrato de entrada mínima para la autenticación.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * 
 * Campos:
 * - email: string, email válido, debe existir en core.usuarios (o core.usuarios vista como identidad E01)
 * - password: string, debe ser compatible con hash BCrypt almacenado en la tabla core.usuarios
 * 
 * Relaciones cruzadas:
 * - Este DTO es consumido por AuthUseCase::execute()
 * - Es recibido desde AuthController@login a través del route POST /api/v1/auth/login
 * - Es creado por el cliente (frontend/mobile) y validado por FormRequest antes de llegar aquí
 * - No contiene fields de refresco de token, reset de password ni perfil completo (eso sería otro DTO)
 */
final class AuthLoginDTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
    ) {}

    /**
     * Crear una instancia desde un array asociativo.
     * Usado internamente por AuthController cuando recibe el request HTTP.
     *
     * @param array $data Array asociativo con keys 'email' y 'password'
     * @return self Nueva instancia de AuthLoginDTO
     * 
     * Nota: Este método es llamado desde AuthController@login después de la validación del FormRequest.
     * El FormRequest asegura que email y password vengan y tengan formato válido antes de crear este DTO.
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            email: $data['email'] ?? '',
            password: $data['password'] ?? '',
        );
    }

    /**
     * Convertir a array para depuración o logging.
     *
     * @return array Arreglo asociativo sin la password (por seguridad, se omite en el output)
     * 
     * Nota: Se omite password intencionalmente por seguridad; nunca debe loguearse ni enviarse al frontend.
     */
    public function toArraySafe(): array
    {
        return [
            'email' => $this->email,
            // password intencionalmente omitido por política de seguridad
        ];
    }
}