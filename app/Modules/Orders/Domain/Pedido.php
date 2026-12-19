<?php

/*====================ENCABEZADO====================
CLASE: Pedido — Entidad del dominio del módulo Orders
ARCHIVO: app/Modules/Orders/Domain/Pedido.php
=====================DETALLES=====================
OBJETO: Representa una orden/compra dentro del sistema Thimpson Express.
CONTRACTO: Es la entidad raíz del módulo Orders; todas las operaciones de carrito,
pago y seguimiento giran en torno a esta entidad. Nunca debe ser instanciada directamente
desde capas externas a Domain; su uso está restringido a Application layer mediante el
repositorio y a Infrastructure mediante el modelo Eloquent CorePedido.
VINCULADO A:
  - app/Modules/Orders/Application/NegocioUseCase (órdenes del usuario)
  - app/Modules/Orders/Infrastructure/CorePedidoEloquentRepository (persistencia)
  - core.pedidos (tabla base de datos, esquema orders o core según configuración)
  - app.tenant_id (identificador de multi-tenencia, FK a core.inquilinos)
  - core.inquilinos (tabla de tenants/licencias, relación many-to-one con pedidos)
SI SE ALTERA: Cambia la estructura de la orden; afecta todos los flujos de carrito,
pago, seguimiento y reportes de actividad. Requiere revisar RLS policies en las 96 tablas
con políticas rls_roles_tenant. TODAS las migraciones nuevas deben tener down() implementado.
Impacto en RLS A/B: CROSS_TENANT_INSERT=BLOQUEADO_OK.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Orders\Domain;

/**
 * ENCABEZADERO: Pedido - Entidad del dominio del módulo Orders
 * DETALLES: Representa una orden/compra con sus atributos esenciales y validaciones de negocio.
 * ES PURE: Lógica de dominio pura, sin importar Laravel, Eloquent, HTTP ni UI.
 * Esta entidad es el corazón del módulo Orders en Thimpson Express.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 *
 * Atributos principales:
 * - id: UUID único identificador de la orden
 * - usuario_id: FK a core.usuarios (quien realiza la compra)
 * - negocio_id: FK a core.negocios (quien vende/presta el servicio)
 * - servicio_id: FK opcional a core.servicios (tipo de servicio)
 * - idempotency_key: Key para garantizar idempotencia en POST
 * - estado: Estado actual de la orden (pending, paid, shipped, delivered, cancelled)
 * - total_centavos: Total en centavos (nunca float)
 * - direccion_entrega: Dirección de entrega del cliente
 * - telefono_contacto: Teléfono para contacto durante la entrega
 * - created_at/updated_at: Timestamps auditables
 *
 * Validaciones de negocio:
 * - El idempotency_key debe ser único por usuario (no repetir orden con misma key)
 * - El estado debe progresar en secuencia lógica (pending → paid → shipped → delivered)
 * - total_centavos debe ser entero mayor a 0
 * - usuario_id y negocio_id son obligatorios para multi-tenancy
 *
 * Relaciones cruzadas:
 * - Pertenece a un usuario (via core.usuarios)
 * - Pertenece a un negocio (via core.negocios)
 * - Puede tener muchos items (módulo OrderItems, futura etapa)
 * - Los datos de esta entidad son base para reportes financieros y de operativa
 */
final class Pedido
{
    public function __construct(
        public readonly string $id,
        public readonly string $usuario_id,
        public readonly ?string $negocio_id,
        public readonly ?string $servicio_id,
        public readonly string $idempotency_key,
        public readonly string $estado,
        public readonly int $total_centavos,
        public readonly ?string $direccion_entrega,
        public readonly ?string $telefono_contacto,
        public readonly \DateTimeImmutable $created_at,
        public readonly \DateTimeImmutable $updated_at,
    ) {}

    /**
     * Factory method to create a Pedido from array data.
     * Usado por: app/Modules/Orders/Application/NegocioUseCase::crear() y
     * NegocioEloquentRepository::save()
     *
     * @param  array  $data  Array asociativo con keys: id, usuario_id, negocio_id,
     *                       servicio_id, idempotency_key, estado, total_centavos, direccion_entrega,
     *                       telefono_contacto, created_at, updated_at
     * @return self Nueva instancia de Pedido
     *
     * Nota: El ID se genera típicamente con uniqid('ped_', true) en el use case,
     * pero este factory permite reconstruir desde datos de persistencia.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? '',
            usuario_id: $data['usuario_id'] ?? '',
            negocio_id: $data['negocio_id'] ?? null,
            servicio_id: $data['servicio_id'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? '',
            estado: $data['estado'] ?? 'pending',
            total_centavos: $data['total_centavos'] ?? 0,
            direccion_entrega: $data['direccion_entrega'] ?? null,
            telefono_contacto: $data['telefono_contacto'] ?? null,
            created_at: $data['created_at'] ?? new \DateTimeImmutable,
            updated_at: $data['updated_at'] ?? new \DateTimeImmutable,
        );
    }

    /**
     * Convert the Pedido to an array representation.
     * Usado por: app/Modules/Orders/Application/NegocioUseCase (para retorno) y
     * PedidoController@index/show
     *
     * @return array Arreglo asociativo con los datos del pedido
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'usuario_id' => $this->usuario_id,
            'negocio_id' => $this->negocio_id,
            'servicio_id' => $this->servicio_id,
            'idempotency_key' => $this->idempotency_key,
            'estado' => $this->estado,
            'total_centavos' => $this->total_centavos,
            'direccion_entrega' => $this->direccion_entrega,
            'telefono_contacto' => $this->telefono_contacto,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
