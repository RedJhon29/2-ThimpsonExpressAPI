<?php

/*====================ENCABEZADO====================
CLASE: NegocioUseCase — Caso de uso para operaciones Business del módulo Business
ARCHIVO: app/Modules/Business/Application/NegocioUseCase.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Orquesta el CRUD completo de negocios usando el repositorio. Este use case es el puente entre la presentación (NegocioController) y la infraestructura (repositorio).
PURE: Caso de uso application layer, puede importar Domain e Infrastructure, pero Domain nunca importa Application.
VINCULADO A:
  - app/Modules/Business/Domain/Negocio.php (entidad principal en la que operan todos los métodos)
  - app/Modules/Business/Domain/NegocioRepository.php (contrato inyectado por dependecny injection)
  - app/Modules/Business/Infrastructure/NegocioEloquentRepository.php (implementación concreta inyectada)
  - app/Modules/Identity/Domain/Usuario.php (posiblemente el usuario dueño/creador del negocio, via tenant_id)
  - app/Modules/Business/Application/NegocioDTO.php (DTO de entrada/salida para los datos)
  - core.negocios (tabla base de datos donde operan los queries)
  - app.tenant_id (contexto de multi-tenencia, filtro obligatorio en todas las queries)
  - core.inquilinos (tabla de referencia para tenant_id FK)
SI ALTERA: Cambia todo el flujo CRUD de la API /api/v1/negocios/* (store, index, show, update, destroy).
Cualquier cambio en cómo se filtra por tenant_id debe revisarse contra las RLS policies en core.negocios.
TODAS las migraciones nuevas deben tener down() implementado. Impacto en RLS: el filtro por tenant_id es crítico para CROSS_TENANT_INSERT=BLOQUEADO_OK; cualquier cambio que elimine ese filtro rompería el aislamiento entre tenants.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Business\Application;

use App\Modules\Business\Domain\Negocio;
use App\Modules\Business\Domain\NegocioRepository;

/**
 * ENCABEZADERO: NegocioUseCase - Caso de uso para operaciones Business
 * DETALLES: Orquesta el CRUD completo de negocios usando el repositorio.
 * PURE: Caso de uso application layer, contiene lógica de orquestación y validación.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 *
 * Flujo de trabajo y métodos:
 *
 * 1. crear(NegocioDTO $dto): Negocio
 *    - Recibe datos validadidos a través del DTO
 * - Verifica que el NIT no esté duplicado para el tenant actual (via repository->existsWithNit())
 * - Genera un ID único con uniqid('neg_', true)
 * - Persiste el negocio a través del repositorio
 * - Retorna la entidad Negocio con los datos completos
 *
 * 2. actualizar(string $id, NegocioDTO $dto): Negocio
 *    - Busca el negocio por ID (retorna null si no existe)
 * - Verifica que el nuevo NIT no colisione con otro negocio del mismo tenant
 * - Actualiza los datos a través del repositorio manteniendo el tenant_id original
 * - Retorna la entidad actualizada
 *
 * 3. obtener(string $id): ?Negocio
 *    - Busca el negocio por ID
 *    - Retorna null si no existe (no lanza excepción, para mantener contrato limpio)
 *
 * 4. listarPorTenant(string $tenant_id): collection
 *    - Filtra todos los negocios por tenant_id (obligatorio para multi-tenancy)
 * - Retorna colección de entidades Negocio
 * - Usado por NegocioController@index para listar solo los del tenant actual
 *
 * Dependencias cruzadas:
 * - Importa desde Domain: Negocio (entidad de retorno), NegocioRepository (inyectado)
 * - Importa desde Infrastructure: NegocioEloquentRepository (implementación inyectada)
 * - Importa desde Application: NegocioDTO (objetos de transferencia)
 * - Nunca importar HTTP request directamente; todo viene ya DTO-ificado
 * - El tenant_id se obtiene del contexto middleware actual (app().tenant_id), nunca como parámetro suelto
 *
 * Patrones importantes:
 * - El tenant_id es un filtro obligatorio en TODAS las queries (no es opcional)
 * - El NIT debe ser único por tenant (validación de negocio antes de persistir)
 * - Las operaciones de update deben preservar el tenant_id original (no permitir cambiar de tenant)
 *
 * Escenarios de error y códigos:
 * - Negocio no encontrado: excepción 404 con mensaje "Negocio no encontrado"
 * - NIT duplicado: excepción 409 con mensaje "Ya existe un negocio con ese NIT"
 * - Intento de cruce de tenant: bloqueado por RLS, retorna 403 o error personalizado
 */
final class NegocioUseCase
{
    public function __construct(
        private readonly NegocioRepository $repository,
    ) {}

    /**
     * Crear un nuevo negocio.
     *
     * @param  NegocioDTO  $dto  Datos validados del negocio a crear
     * @return Negocio EntidadNegocio recién creada
     *
     * @throws Exception con código 409 si el NIT ya existe para el tenant actual
     *
     * Flujo:
     * 1. Validar que NIT no exista ya para tenant actual (repository->existsWithNit())
     * 2. Generar ID único: uniqid('neg_', true)
     * 3. Persistir: repository->save(Negocio::fromArray con ID generado + datos + tenant_id actual)
     * 4. Retornar entidad completa
     */
    public function crear(NegocioDTO $dto): Negocio
    {
        // Verificar que el NIT no esté duplicado para el tenant actual
        if ($this->repository->existsWithNit($dto->nit)) {
            throw new \Exception('Ya existe un negocio con ese NIT', 409);
        }

        $negocio = $this->repository->save(
            Negocio::fromArray([
                'id' => uniqid('neg_', true),
                'nombre' => $dto->nombre,
                'razon_social' => $dto->razon_social,
                'nit' => $dto->nit,
                'telefono' => $dto->telefono,
                'email' => $dto->email,
                'tenant_id' => app('tenant_id'), // Viene del middleware de auth, nunca explícito en request
            ])
        );

        return $negocio;
    }

    /**
     * Actualizar un negocio existente.
     *
     * @param  string  $id  ID del negocio a actualizar
     * @param  NegocioDTO  $dto  Datos actualizados
     * @return Negocio Entidad actualizada
     *
     * @throws Exception 404 si no encuentra el negocio, 409 si NIT duplicado
     *
     * Flujo:
     * 1. Buscar negocio por ID (si no existe, excepción 404)
     * 2. Verificar que nuevo NIT no colisione con otros negocios del MISMO tenant (excluir el actual)
     * 3. Actualizar: repository->save con datos nuevos pero tenant_id preserved
     * 4. Retornar entidad actualizada
     */
    public function actualizar(string $id, NegocioDTO $dto): Negocio
    {
        $negocio = $this->repository->obtener($id);

        if (! $negocio) {
            throw new \Exception('Negocio no encontrado', 404);
        }

        // Verificar duplicidad excluyendo el negocio actual
        if ($this->repository->existsWithNitExcluding($dto->nit, $id)) {
            throw new \Exception('Ya existe un negocio con ese NIT', 409);
        }

        $negocio = $this->repository->save(
            Negocio::fromArray([
                'id' => $id,
                'nombre' => $dto->nombre,
                'razon_social' => $dto->razon_social,
                'nit' => $dto->nit,
                'telefono' => $dto->telefono,
                'email' => $dto->email,
                'tenant_id' => $negocio->tenant_id, // Preservar tenant original, no permitir cambio
            ])
        );

        return $negocio;
    }

    /**
     * Obtener un negocio por ID.
     *
     * @param  string  $id  ID del negocio
     * @return ?Negocio Entidad si existe, null si no
     *
     * Nota: Este método usa el repositorio internamente. El controller decidirá
     * si lanzar 404 o respuesta basándose en el null return.
     */
    public function obtener(string $id): ?Negocio
    {
        return $this->repository->obtener($id);
    }

    /**
     * Listar negocios por tenant.
     *
     * @param  string  $tenant_id  ID del tenant (viene del contexto middleware, no del parámetro API)
     * @return array Arreglo de entidades Negocio convertidas a array
     *
     * Flujo:
     * 1. repository->listarPorTenant(tenant_id) → retorna colección de modelos Eloquent
     * 2. array_map sobre cada entidad → convertir a array via toArray()
     * 3. Retornar con meta de total
     */
    public function listarPorTenant(): array
    {
        $coleccion = $this->repository->listarPorTenant(app('tenant_id'));

        return array_map(
            fn ($n) => $n->toArray(),
            $coleccion
        );
    }
}
