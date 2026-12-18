/*====================ENCABEZADO====================
CLASE: NegocioDTO — DTO para operaciones Business del módulo Business
ARCHIVO: app/Modules/Business/Application/NegocioDTO.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Objeto de transferencia de datos (DTO) que encapsula los datos necesarios para crear o actualizar un negocio.
PURE: DTO application layer, pura transferencia de datos, sin lógica de negocio.
VINCULADO A: 
  - app/Modules/Business/Application/NegocioUseCase::crear() y ::actualizar() (consume este DTO)
  - app/Modules/Business/Application/NegocioController@store y ::update (lo recibe del request HTTP)
  - app/Modules/Business/Presentation/NegocioController (lo mapea desde el request HTTP entrante)
  - Validación previa por FormRequest (no mostrado aquí, pero referenciado en cadena de middleware)
SI SE ALTERA: Cambiar la estructura de este DTO requiere actualizar:
  - El FormRequest de validación (regla personalizada o regla integrada de Laravel)
  - NegocioController@store y ::update (mapeo de fields del request)
  - NegocioUseCase::crear() y ::actualizar() (firma y lógica de uso)
  - NegocioDomain::fromArray() (si los keys no coinciden, fallará la conversión)
  - Cualquier validador personalizado que use estos fields
Rompería el contrato de las rutas POST/PUT /api/v1/negocios si se cambian names o tipos de fields.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: NegocioDTO - DTO para operaciones Business
 * DETALLES: Objeto de transferencia de datos que encapsula los datos necesarios para crear o actualizar un negocio.
 * ES PURE: DTO puro, no contiene lógica alguna, solo datos.
 * Es el contrato de entrada/salida para las operaciones CRUD de negocio.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * 
 * Campos del DTO y su propósito:
 * - nombre: Nombre comercial del negocio (required, max 100 chars)
 * - razon_social: Razón social o nombre legal (required, max 150 chars)
 * - nit: Número de identificación tributaria (required, único por tenant, formato: solo dígitos o con guiones según país)
 * - telefono: Teléfono de contacto opcional (formato: +[country code] [number], máximo 20 chars)
 * - email: Email corporativo opcional (debe ser email válido si se provee)
 * 
 * Restricciones de negocio en los fields:
 * - nombre y razon_social son required (obligatorios); no pueden estar vacíos
 * - nit es required y debe ser único por tenant (validación a nivel de repositorio/business rule)
 * - telefono y email son opcionales; si se proveen deben ser válidos según formato esperado
 * - tenant_id NUNCA viene en este DTO; se inyecta desde el contexto middleware (app.tenant_id)
 * 
 * Relaciones cruzadas:
 * - Este DTO es consumido por NegocioUseCase::crear() y ::actualizar()
 * - Es recibido desde NegocioController a través del request HTTP POST/PUT /api/v1/negocios
 * - El FormRequest valida antes que este DTO sea creado (reglas Laravel o reglas personalizadas)
 * - No contiene tenant_id (ese es un concepto interno, inyectado por middleware, no por usuario final)
 * - No contiene ID (este se genera automáticamente en crear, y se pasa explicitamente en actualizar)
 * 
 * Flujo completo:
 * 1. Cliente envía POST /api/v1/negocios con JSON {nombre, razon_social, nit, telefono?, email?}
 * 2. FormRequest valida rules (required, unique:nit por tenant, email format si provee, etc.)
 * 2. Controller mapea request a NegocioDTO::fromRequest()
 * 3. UseCase::crear() valida reglas de negocio adicionales (NIT duplicado por tenant)
 * 4. Repository persiste en core.negocios con tenant_id desde middleware
 * 5. Retorno exitoso con datos del negocio creado
 */
final class NegocioDTO
{
    public function __construct(
        public readonly string $nombre,
        public readonly string $razon_social,
        public readonly string $nit,
        public readonly ?string $telefono,
        public readonly ?string $email,
    ) {}

    /**
     * Crear una instancia desde un array asociativo (usado desde el controller).
     *
     * @param array $data Array asociativo con keys: nombre, razon_social, nit, telefono?, email?
     * @return self Nueva instancia de NegocioDTO
     * 
     * Nota: Este método es llamado desde NegocioController@store y ::update después de
     * la validación del FormRequest. El FormRequest asegura que los campos required vengan
     * y que los opcionales tengan formato válido si se proveen.
     */
    public static function fromRequest(array $data): self
    {
        return new self(
            nombre: $data['nombre'] ?? '',
            razon_social: $data['razon_social'] ?? '',
            nit: $data['nit'] ?? '',
            telefono: $data['telefono'] ?? null,
            email: $data['email'] ?? null,
        );
    }

    /**
     * Convertir a array para depuración o logging.
     *
     * @return array Arreglo asociativo sin fields nulos (por limpieza)
     * 
     * Nota: Se filtran valores null para mantener el array limpio en logs y depuración.
     * En el uso real (persistencia), los nulls son válidos para telefono y email.
     */
    public function toArrayClean(): array
    {
        $data = [
            'nombre' => $this->nombre,
            'razon_social' => $this->razon_social,
            'nit' => $this->nit,
        ];

        if (! is_null($this->telefono)) {
            $data['telefono'] = $this->telefono;
        }

        if (! is_null($this->email)) {
            $data['email'] = $this->email;
        }

        return $data;
    }
}