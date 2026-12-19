<?php

/*====================ENCABEZADO====================
CLASE: CorePedidoEloquentRepository — Implementación Eloquent del repositorio del módulo Orders
ARCHIVO: app/Modules/Orders/Infrastructure/CorePedidoEloquentRepository.php
==================================================*/
use App\Models\CorePedido;
use App\Modules\Orders\Domain\Pedido;
use App\Modules\Orders\Domain\PedidoRepository;
use Illuminate\Support\Collection;

/**
 * ENCABEZADERO: CorePedidoEloquentRepository - Implementación Eloquent del repositorio
 * DETALLES: Adaptador concreto que usa Eloquent ORM para interactuar con la tabla orders.pedidos en la base de datos PostgreSQL 18.3.
 * PUEDE importar: Application y Domain, pero Domain nunca importa Infrastructure (regla ADR-018).
 * SÓLO CAPA de persistencia: Esta es la única capa que toca la base de datos directamente mediante Eloquent.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 *
 * Responsabilidades:
 * - find(string $id): ?Pedido → Query: SELECT * FROM orders.pedidos WHERE id = $id
 * - save(Pedido $pedido): void → Insert o Update dependiendo de firstOrNew con id del pedido
 * - existsWithIdempotencyKey(string $key): bool → Check de existencia antes de crear orden duplicado
 * - listByUser(string $user_id): collection → Listado de pedidos por usuario
 * - listByBusiness(string $business_id): collection → Listado de pedidos por negocio
 *
 * Consideraciones de RLS (Row Level Security):
 * - Todas las queries deben incluir el filtro por tenant_id usando current_setting('app.tenant_id', true)::uuid
 * - Las políticas rls_roles_tenant bloquean inserts cruzados entre tenants (CROSS_TENANT_INSERT=BLOQUEADO_OK)
 * - Es obligatorio usar SET LOCAL ROLE rol_prueba_rls (NOBYPASSRLS) en tests de aislamiento
 * - La base de datos local es PostgreSQL 18.3 (no 16 como dice el corpus viejo)
 *
 * Relación con otros archivos:
 * - Implementa PedidoRepository (contrato desde Domain)
 * - Usa PedidoDomain (entidad) para conversión a/from array
 * - Es usado por NegocioUseCase (Application layer) para todas las operaciones CRUD
 * - Interactúa con core.usuarios y core.negocios para validación de FK
 */
class CorePedidoEloquentRepository implements PedidoRepository
{
    public function find(string $id): ?Pedido
    {
        $model = CorePedido::where('id', $id)
            ->where('tenant_id', env('APP_TENANT_ID', null))
            ->first();

        if (! $model) {
            return null;
        }

        return Pedido::fromArray([
            'id' => $model->id,
            'usuario_id' => $model->usuario_id,
            'negocio_id' => $model->negocio_id,
            'servicio_id' => $model->servicio_id,
            'idempotency_key' => $model->idempotency_key,
            'estado' => $model->estado,
            'total_centavos' => $model->total_centavos,
            'direccion_entrega' => $model->direccion_entrega,
            'telefono_contacto' => $model->telefono_contacto,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);
    }

    public function save(Pedido $pedido): void
    {
        $model = CorePedido::firstOrNew([
            'id' => $pedido->id,
        ]);

        $model->usuario_id = $pedido->usuario_id;
        $model->negocio_id = $pedido->negocio_id;
        $model->servicio_id = $pedido->servicio_id;
        $model->idempotency_key = $pedido->idempotency_key;
        $model->estado = $pedido->estado;
        $model->total_centavos = $pedido->total_centavos;
        $model->direccion_entrega = $pedido->direccion_entrega;
        $model->telefono_contacto = $pedido->telefono_contacto;
        $model->save();
    }

    public function existsWithIdempotencyKey(string $key): bool
    {
        return CorePedido::where('idempotency_key', $key)->exists();
    }

    public function listByUser(string $user_id): Collection
    {
        return CorePedido::where('usuario_id', $user_id)
            ->get();
    }

    public function listByBusiness(string $business_id): Collection
    {
        return CorePedido::where('negocio_id', $business_id)
            ->get();
    }
}
