<?php

/*====================ENCABEZADO====================
CLASE: PedidoRepository — Interfaz del repositorio del dominio del módulo Orders
ARCHIVO: app/Modules/Orders/Domain/PedidoRepository.php
=====================DETALLES=====================
OBJETO: Define el contrato (interfaz) para el repositorio de pedidos en la capa Domain.
PURE: Layer de Domain, NUNCA importa Laravel, Eloquent, HTTP, UI ni ningún framework.
Este es el contrato que las capas superiores (Application) dependen por inversión
de dependencia.
VINCULADO A:
  - app/Modules/Orders/Domain/Pedido (entidad que el repositorio debe poder obtener y guardar)
  - app/Modules/Orders/Application/NegocioUseCase (usa este repositorio inyectado por dependecny injection)
  - cualquier clase que necesite operar sobre pedidos sin saber de bases de datos
  o Eloquent
SI SE ALTERA: Cambiar la interfaz del repositorio rompe el contrato de dependency
injection en todas las clases que lo tengan inyectado (principalmente NegocioUseCase).
Cualquier nuevo método añadido aquí debe ser implementado por la clase Infrastructure
correspondiente (CorePedidoEloquentRepository) o quedaría como método abstracto no
implementado, causando error en tiempo de ejecución. El principio de inversión de
dependencias (DIP) establece que dependan de abstracciones, no de concretos.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Orders\Domain;

/**
 * ENCABEZADERO: PedidoRepository - Interfaz del repositorio del dominio
 * DETALLES: Define el contrato para obtener y almacenar pedidos en la capa Domain.
 * ES PURE: Domain layer puro, no sabe nada de bases de datos, Eloquent, HTTP
 * ni frameworks.
 * Este es el contrato que las capas superiores (Application) dependen por invención
 * de dependencia.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 *
 * Principio aplicado: Inversión de Dependencias (Dependency Inversion Principle - DIP)
 * - Las capas Application e Infrastructure dependen de esta abstracción en Domain
 * - Domain nunca depende de Application o Infrastructure
 * - Esto permite cambiar la implementación del repositorio (ej. cambiar de Eloquent
   a otro ORM) sin modificar el código de la capa Application, siempre y cuando se
   mantenga la firma de los métodos
 *
 * Métodos del contrato:
 * - find(string $id): ?Pedido → Recuperar una orden por su ID
 * - save(Pedido $pedido): void → Persistir una orden (insert o update)
 * - existsWithIdempotencyKey(string $key): bool → Verificar si ya existe una orden
   con esa key (para garantizar idempotencia)
 - listByUser(string $userId): collection → Listar pedidos de un usuario
 - listByBusiness(string $businessId): collection → Listar pedidos de un negocio
 -
 * Implementaciones concretas:
 * - app/Modules/Orders/Infrastructure/CorePedidoEloquentRepository.php (usa Eloquent
   ORM)
 * - Futuras implementaciones podrían usar: Doctrine, raw PDO, o cualquier otro ORM
 *
 * Restricciones:
 * - NUNCA agregar métodos que usen Query Builder, Eloquent, o facades de Laravel aquí
 * - NUNCA importar classes de Laravel o PHP en esta capa
 * - La firma de los métodos debe ser consistente con lo que espera NegocioUseCase
 */
interface PedidoRepository
{
    /**
     * Recuperar una orden por su ID.
     *
     * @param  string  $id  ID de la orden (UUID string)
     * @return Pedido|null Entidad Pedido si se encuentra, null si no existe
     *
     * Nota: Esta es la firma esperada por NegocioUseCase::obtener(). Cualquier cambio
     * aquí debe actualizar también NegocioUseCase si se modifica la firma.
     */
    public function find(string $id): ?Pedido;

    /**
     * Persistir una orden en la base de datos.
     *
     * @param  Pedido  $pedido  EntidadPedido a guardar
     * @return void
     *
     * Nota: La implementación decide si es INSERT o UPDATE basándose en si el pedido
     * ya tiene ID asignado (new vs existing).
     */
    public function save(Pedido $pedido): void;

    /**
     * Verificar si ya existe una orden con el key de idempotency proporcionado.
     *
     * @param  string  $key  Key de idempotency a verificar
     * @return bool true si ya existe, false si no
     *
     * Usado antes de crear una nueva orden para evitar duplicados con la misma key.
     * La verificación considera el usuario_id para idempotencia por usuario.
     */
    public function existsWithIdempotencyKey(string $key): bool;

    /**
     * Listar pedidos por usuario.
     *
     * @param  string  $userId  ID del usuario (usuario_id UUID string)
     * @return collection Colección de Pedido (puede estar vacío)
     *
     * Nota: Esta es la firma esperada por NegocioUseCase::listarPorUsuario().
     * Cualquier cambio aquí debe actualizar también NegocioUseCase si se modifica
     * la firma o el tipo de retorno.
     */
    public function listByUser(string $userId): collection;

    /**
     * Listar pedidos por negocio.
     *
     * @param  string  $businessId  ID del negocio (negocio_id UUID string)
     * @return collection Colección de Pedido (puede estar vacío)
     *
     * Nota: Esta es la firma esperada por NegocioUseCase::listarPorNegocio().
     * Cualquier cambio aquí debe actualizar también NegocioUseCase si se modifica
     * la firma o el tipo de retorno.
     */
    public function listByBusiness(string $businessId): collection;
}
