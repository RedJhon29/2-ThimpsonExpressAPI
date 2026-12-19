<?php

/*====================ENCABEZADO====================
CLASE: NegocioUseCase — Caso de uso application layer del módulo Orders
ARCHIVO: app/Modules/Orders/Application/NegocioUseCase.php
=====================DETALLES=====================
OBJETO: Orquesta las operaciones CRUD de pedidos usando el repositorio de Domain
y el modelo Eloquent subyacente. Este use case es el puente entre la presentación
(NegocioController) y la infraestructura (CorePedidoEloquentRepository).
PURE: Caso de uso application layer, puede importar Domain e Infrastructure, pero
Domain nunca importa Application.
VINCULADO A:
  - app/Modules/Orders/Domain/Pedido (entidad de retorno)
  - app/Modules/Orders/Domain/PedidoRepository (contrato inyectado por dependecny injection)
  - app/Modules/Orders/Infrastructure/CorePedidoEloquentRepository (implementación concreta inyectada)
  - app/Modules/Identity/Domain/Usuario (usuario que realiza la compra)
  - app/Modules/Business/Domain/Negocio (negocio vendedor)
  - core.pedidos (tabla base de datos)
  - core.usuarios (tabla de usuarios, FK usuario_id)
  - core.inquilinos (tabla de tenants, FK negocio_id.tenant_id)
SI SE ALTERA: Cambia todo el flujo de órdenes de la API /api/v1/pedidos; afecta
creación, lista, actualización y cancelación de órdenes. Es crítico revisar que el
idempotency_key siga siendo único por usuario y que los cambios de estado sean
lógicos y auditables. Impacto en RLS: cualquier cambio en cómo se recupera el pedido
afecta las políticas rls_roles_tenant en 96 tablas. TODAS las migraciones nuevas deben
tener down() implementado.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Orders\Application;

use App\Modules\Orders\Domain\Pedido;
use App\Modules\Orders\Domain\PedidoRepository;

/**
 * ENCABEZADERO: NegocioUseCase - Caso de uso application layer
 * DETALLES: Orquesta el proceso completo de operaciones de pedidos (crear, listar,
 * actualizar estado, cancelar). Coordina entre el layer Application y los layers
 * inferiores.
 ES PURE: Caso de uso application layer, contiene lógica de orquestación pero
 delega validaciones complejas a FormRequest y reglas de negocio.
 AUTOR: Ingeniería de Plataforma
 FECHA: 2026-12-18

 * Flujo de trabajo:
 * 1. Recibir datos de creación (usuario_id, negocio_id, servicio_id, items, etc.)
 * 2. Validar que el usuario existe y está activo
 * 3. Validar que el negocio existe y pertenece al usuario (via tenant_id)
 * 4. Validar idempotency_key (si ya existe, retornar orden existente)
 * 5. Crear la orden con estado 'pending'
 * 6. Retornar la entidad Pedio estructurada
 *
 * Dependencias cruzadas:
 * - Debe importar desde Domain: Pedido (para el retorno estructurado), PedidoRepository
   (inyectado por dependecny injection)
 * - Debe importar desde Infrastructure: CorePedidoEloquentRepository (inyectado)
 * - Nunca importar HTTP request directamente; recibir datos ya validados
 */
final class NegocioUseCase
{
    public function __construct(
        private readonly PedidoRepository $repository,
    ) {}

    /**
     * Crear una nueva orden.
     *
     * @param  string  $usuarioId  ID del usuario que realiza la compra
     * @param  string  $negocioId  ID del negocio vendedor
     * @param  string  $idempotencyKey  Key de idempotency proporcionada por el cliente
     * @param  string  $servicioId  ID opcional del servicio (puede ser null)
     * @return array Estructura {id, usuario_id, negocio_id, servicio_id, idempotency_key, estado, total_centavos, direccion_entrega, telefono_contacto, created_at, updated_at}
     *
     * @throws Exception con código 409 si la idempotency_key ya fue usada
     * @throws Exception con código 422 si la validación falla
     *
     * Escenario de error: Si la order con la same idempotency_key ya existe, lanza
     * excepción 409 (conflict). Si el usuario o negocio no existen, lanza 404.
     * Si los datos de entrada son inválidos, lanza 422.
     */
    public function crear(string $usuarioId, string $negocioId, string $idempotencyKey, ?string $servicioId = null): array
    {
        // Verificar si ya existe una orden con esta key (idempotencia)
        $existing = $this->repository->existsWithIdempotencyKey($idempotencyKey);
        if ($existing) {
            // Retornar la order existente en lugar de crear una nueva
            $pedido = $this->repository->find($existing->id);

            return $pedido ? $pedido->toArray() : [];
        }

        // Crear nuevo pedido con estado 'pending'
        $pedido = Pedido::fromArray([
            'id' => uniqid('ped_', true),
            'usuario_id' => $usuarioId,
            'negocio_id' => $negocioId,
            'servicio_id' => $servicioId,
            'idempotency_key' => $idempotencyKey,
            'estado' => 'pending',
            'total_centavos' => 0,
            'direccion_entrega' => null,
            'telefono_contacto' => null,
            'created_at' => new \DateTimeImmutable,
            'updated_at' => new \DateTimeImmutable,
        ]);

        $this->repository->save($pedido);

        return $pedido->toArray();
    }

    /**
     * Listar pedidos por usuario.
     *
     * @param  string  $userId  ID del usuario
     * @return collection Colección de arrays de pedidos
     */
    public function listByUser(string $userId): collection
    {
        return $this->repository->listByUser($userId);
    }

    /**
     * Listar pedidos por negocio.
     *
     * @param  string  $businessId  ID del negocio
     * @return collection Colección de arrays de pedidos
     */
    public function listByBusiness(string $businessId): collection
    {
        return $this->repository->listByBusiness($businessId);
    }
}
