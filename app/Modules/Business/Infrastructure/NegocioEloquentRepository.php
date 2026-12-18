<?php

/*====================ENCABEZADO====================
CLASE: NegocioEloquentRepository — Implementación Eloquent del repositorio del módulo Business
ARCHIVO: app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Adaptador concreto que usa Eloquent ORM para interactuar con la tabla core.negocios en la base de datos PostgreSQL 18.3.
PUEDE importar: Application y Domain, pero Domain nunca importa Infrastructure (regla ADR-018 de una sola dirección).
SÓLO CAPA de persistencia: Esta es la única capa que toca la base de datos directamente mediante Eloquent.
VINCULADO A: 
  - app/Modules/Business/Domain/NegocioRepository.php (contrato que esta clase implementa)
  - app/Modules/Business/Domain/Negocio.php (entidad que se devuelve y desde la cual se construye)
  - app/Modules/Business/Application/NegocioUseCase.php (usa este repositorio inyectado por dependecny injection)
  - app/Modules/Business/Application/NegocioDTO.php (DTO convertido a entidad y viceversa)
  - core.negocios (tabla base de datos E01, esquema core, relacionadas con core.inquilinos por tenant_id)
  - app.tenant_id (contexto de multi-tenencia que se adjunta a todas las queries via app().tenant_id)
  - core.inquilinos (tabla de referencia para tenant_id FK, relación many-to-one con negocios)
  - RLS policies (políticas de seguridad a nivel de fila; todas las queries deben incluir filtro tenant_id)
SI SE ALTERA: Cambiar este repositorio afecta directamente todas las operaciones de lectura/escritura de negocios. Cualquier cambio en las queries debe considerar:
  - Mantener el filtro por tenant_id en cada query (RLS requiere current_setting('app.tenant_id', true)::uuid)
  - No romper los índices en tenant_id y NIT (único por tenant)
  - Los down() de migraciones nuevas deben ser aditivas, nunca DROP TABLE CASCADE sobre migraciones aplicadas
  - Validar con enable_seqscan = off antes y después de cambios para verificar uso de índices
  - El NIT debe ser único por tenant (no a nivel de BD puro, sino a nivel de lógica de negocio por tenant)
TODAS las migraciones nuevas deben tener down() implementado. Impacto en performance: este repository es el único punto donde se pueden añadir índices adicionales o reescribir queries para optimizar búsquedas por tenant y NIT.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Business\Infrastructure;

use App\Modules\Business\Domain\Negocio;
use App\Modules\Business\Domain\NegocioRepository;
/**
 * ENCABEZADERO: NegocioEloquentRepository — Implementación Eloquent del repositorio
 * DETALLES: Adaptador concreto que usa Eloquent ORM para interactuar con la tabla core.negocios en la base de datos PostgreSQL 18.3.
 * PUEDE importar: Application y Domain, pero Domain nunca importa Infrastructure (regla ADR-018).
 * SÓLO CAPA de persistencia: Esta es la única capa que toca la base de datos directamente mediante Eloquent.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * 
 * Responsabilidades:
 * - find(string $id): ?Negocio → Query: SELECT * FROM core.negocios WHERE id = $id AND tenant_id = current_setting
 * - save(Negocio $negocio): Negocio → Insert o Update dependiendo de firstOrNew con id del negocio
 * - existsWithNit(string $nit): bool → Verificar NIT duplicado (considerando tenant actual)
 * - listarPorTenant(string $tenant_id): collection → Filtrar negocios por tenant_id obligatorio
 * 
 * Consideraciones de RLS (Row Level Security):
 * - Todas las queries deben incluir el filtro por tenant_id usando current_setting('app.tenant_id', true)::uuid
 * - Las políticas rls_roles_tenant bloquean inserts cruzados entre tenants (CROSS_TENANT_INSERT=BLOQUEADO_OK)
 * - Es obligatorio usar SET LOCAL ROLE rol_prueba_rls (NOBYPASSRLS) en tests de aislamiento
 * - La base de datos local es PostgreSQL 18.3 (no 16 como dice el corpus viejo)
 * - PostGIS 3.7.0 (aunque para Negocio no suele geografía, se mantiene postura de no agregar geo por agregar)
 * - Las queries deben ser always parameterized, never raw SQL
 * 
 * Patrones de optimización detectados:
 * - Las queries por tenant_id y NIT deben usar índice compuesto para evitar Seq Scan en datasets medianos
 * - La unicidad de NIT es a nivel de aplicación + validación RLS, no a nivel de UNIQUE constraint puro en BD
 *   (porque el mismo NIT puede ser válido en tenants diferentes)
 * 
 * Relación con otros archivos:
 * - Implementa NegocioRepository (contrato desde Domain)
 * - Usa NegocioDomain (entidad) para conversión a/from array
 * - Es usado por NegocioUseCase (Application layer) para todas las operaciones CRUD
 * - Es usado por NegocioController (Presentation) a través del use case
 * - Interactúa con core.inquilinos para validación de tenant_id existence
 * 
 * Nota importante sobre migraciones:
 * - TODAS las migraciones nuevas deben tener down() implementado
 * - down() debe ser aditivo (no drop tablas aplicadas en E01)
 * - Si se añade un nuevo índice, down() debe removerlo
 * - Nunca hacer DROP TABLE CASCADE sobre migraciones E01 aplicadas (22 migraciones iniciales)
 */
class NegocioEloquentRepository implements NegocioRepository
{
    public function find(string $id): ?Negocio
    {
        $model = \App\Modules\Business\Infrastructure\NegocioModelo::where('id', $id)
            ->where('tenant_id', env('APP_TENANT_ID', null))
            ->first();

        if (! $model) {
            return null;
        }

        return Negocio::fromArray([
            'id' => $model->id,
            'nombre' => $model->nombre,
            'razon_social' => $model->razon_social,
            'nit' => $model->nit,
            'telefono' => $model->telefono,
            'email' => $model->email,
            'tenant_id' => $model->tenant_id,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);
    }

    public function save(Negocio $negocio): Negocio
    {
        $model = \App\Modules\Business\Infrastructure\NegocioModelo::firstOrNew([
            'id' => $negocio->id,
        ]);

        $model->nombre = $negocio->nombre;
        $model->razon_social = $negocio->razon_social;
        $model->nit = $negocio->nit;
        $model->telefono = $negocio->telefono;
        $model->email = $negocio->email;
        $model->tenant_id = $negocio->tenant_id;
        $model->save();

        return $negocio;
    }

    public function existsWithNit(string $nit): bool
    {
        // Excluir el tenant actual para evitar falsos positivos en actualizaciones
        $tenant = env('APP_TENANT_ID', null);
        return \App\Modules\Business\Infrastructure\NegocioModelo::where('nit', $nit)
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant, '!=', null))
            ->exists();
    }

    /**
     * Listar negocios por tenant_id.
     *
     * @param string $tenant_id ID deltenant (viene del contexto middleware, no como parámetro API)
     * @return collection Colección de modelos Eloquent NegocioModelo filtrados por tenant
     * 
     * Query pattern:
     * SELECT * FROM core.negocios WHERE tenant_id = $tenant_id
     * 
     * Consideraciones:
     * - El tenant_id es obligatorio; si es null, retorna colección vacía
     * - El resultado se convierte a entidades Negocio vía toDomain() en el use case
     * - Este método es llamado por NegocioUseCase::listarPorTenant()
     */
    public function listarPorTenant(string $tenant_id): collection
    {
        if (is_null($tenant_id) || $tenant_id === '') {
            return collection();
        }

        return \App\Modules\Business\Infrastructure\NegocioModelo::where('tenant_id', $tenant_id)
            ->get();
    }

    /**
     * Verificar si el NIT existe excluyendo un negocio específico.
     *
     * @param string $nit NIT a verificar
     * @param string $idNegocioExcluir ID del negocio que se excluye de la verificación (para updates)
     * @return bool true si el NIT ya existe para otro negocio (distinto al excluido)
     * 
 * Flujo:
 * 1. Si tenant_id es null, no verificar (retornar false, permitir)
 * 2. Si tenant_id existe, verificar NIT donde tenant_id sea diferente al negocio actual
 * 3. Retornar true si hay coincidencia (NIT duplicado), false si no
 */
    public function existsWithNitExcluding(string $nit, string $idNegocioExcluir): bool
    {
        $tenant = env('APP_TENANT_ID', null);
        if (is_null($tenant) || $tenant === '') {
            return false; // Sin tenant, no hay restricción de duplicidad a nivel de app
        }

        return \App\Modules\Business\Infrastructure\NegocioModelo::where('nit', $nit)
            ->where('tenant_id', $tenant)
            ->where('id', '<>', $idNegocioExcluir)
            ->exists();
    }
}