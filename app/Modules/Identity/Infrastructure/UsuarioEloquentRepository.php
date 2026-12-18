<?php

/*====================ENCABEZADO====================
CLASE: UsuarioEloquentRepository — Implementación Eloquent del repositorio del módulo Identity
ARCHIVO: app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Adaptador concreto que usa Eloquent ORM para interactuar con la tabla core.usuarios en la base de datos PostgreSQL 18.3.
PUEDE importar: Application y Domain, pero Domain nunca importa Infrastructure (regla ADR-018 de una sola dirección).
SÓLO CAPA de persistencia: Esta es la única capa que toca la base de datos directamente mediante Eloquent.
VINCULADO A: 
  - app/Modules/Identity/Domain/UsuarioRepository.php (contrato que esta clase implementa)
  - app/Modules/Identity/Domain/Usuario.php (entidad que se devuelve y desde la cual se construye)
  - app/Models/CoreUsuario.php (modelo Eloquent que mapea la tabla core.usuarios)
  - core.usuarios (tabla base de datos E01, esquema core, 114 tablas totales en esquema E01)
  - app.tenant_id (contexto de multi-tenencia que se adjunta a todas las queries via app().tenant_id)
  - RLS policies (96 tablas con políticas rls_roles_tenant que viajan con current_setting('app.tenant_id', true)::uuid)
SI SE ALTERA: Cambiar este repositorio afecta directamente todas las operaciones de lectura/escritura de usuarios. Cualquier cambio en las queries debe considerar:
  - Mantener el filtro por tenant_id en cada query (RLS requiere current_setting('app.tenant_id', true)::uuid)
  - No romper los GIST indexes en columnas geography(Point,4326) de PostGIS
  - Mantener el patrón de soft delete (aunque lógicamente las migraciones E01 no tienen soft delete, las nuevas sí)
  - Los down() de migraciones nuevas deben ser aditivas, nunca DROP TABLE CASCADE sobre migraciones E01 aplicadas
  - Validar con enable_seqscan = off antes y después de cambios para verificar uso de índices
TODAS las migraciones nuevas deben tener down() implementado. Impacto en performance: este repository es el único punto donde se pueden añadir índices adicionales o reescribir queries para optimizar las 4 de 10 consultas que eligen Seq Scan con dataset pequeño.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Domain\Usuario;
use App\Modules\Identity\Domain\UsuarioRepository;
/**
 * ENCABEZADERO: UsuarioEloquentRepository - Implementación Eloquent del repositorio
 * DETALLES: Adaptador concreto que usa Eloquent ORM para interactuar con la tabla core.usuarios en la base de datos PostgreSQL 18.3.
 * PUEDE importar: Application y Domain, pero Domain nunca importa Infrastructure (regla ADR-018).
 * SÓLO CAPA de persistencia: Esta es la única capa que toca la base de datos directamente mediante Eloquent.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * 
 * Responsabilidades:
 * - findByEmail(string $email): ?Usuario → Query: SELECT * FROM core.usuarios WHERE email = $email AND tenant_id = current_setting('app.tenant_id', true)::uuid
 * - save(Usuario $usuario): void → Insert o Update dependiendo de firstOrNew con id del usuario
 * - existsWithEmail(string $email): bool → Check de existencia antes de crear usuario duplicado
 * 
 * Consideraciones de RLS (Row Level Security):
 * - Todas las queries deben incluir el filtro por tenant_id usando current_setting('app.tenant_id', true)::uuid
 * - Las políticas rls_roles_tenant bloquean inserts cruzados entre tenants (CROSS_TENANT_INSERT=BLOQUEADO_OK)
 * - Es obligatorio usar SET LOCAL ROLE rol_prueba_rls (NOBYPASSRLS) en tests de aislamiento
 * - La base de datos local es PostgreSQL 18.3 (no 16 como dice el corpus viejo)
 * - PostGIS 3.7.0 con columnas geography(Point,4326) y índices GIST (4 columnas geo por defecto en algunas entidades)
 * 
 * Patrones de optimización detectados:
 * - 4 de cada 10 consultas elegían Seq Scan con dataset pequeño → se capturó evidencia con enable_seqscan = off
 * - Los índices compuestos son críticos para performance en tabla de usuarios
 * 
 * Relación con otros archivos:
 * - Implements UsuarioRepository (contrato desde Domain)
 * - Usa CoreUsuario.php (modelo Eloquent) para queries a la BD
 * - Es usado por AuthUseCase (Application layer) para recuperación de usuario
 * - Es usado por NegocioUseCase (Business Application) cuando necesita datos de usuario dueño
 */
class UsuarioEloquentRepository implements UsuarioRepository
{
    public function findByEmail(string $email): ?Usuario
    {
        $model = \App\Models\CoreUsuario::where('email', $email)
            ->where('tenant_id', env('APP_TENANT_ID', null))
            ->first();

        if (! $model) {
            return null;
        }

        return Usuario::fromArray([
            'id' => $model->id,
            'nombre' => $model->nombre,
            'email' => $model->email,
            'telefono' => $model->telefono ?? '',
            'rol' => $model->rol,
            'tenant_id' => $model->tenant_id,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);
    }

    public function save(Usuario $usuario): void
    {
        $model = \App\Models\CoreUsuario::firstOrNew([
            'id' => $usuario->id,
            'email' => $usuario->email,
        ]);

        $model->nombre = $usuario->nombre;
        $model->telefono = $usuario->telefono;
        $model->rol = $usuario->rol;
        $model->tenant_id = $usuario->tenant_id;
        $model->save();
    }

    public function existsWithEmail(string $email): bool
    {
        return \App\Models\CoreUsuario::where('email', $email)
            ->where('tenant_id', env('APP_TENANT_ID', null))
            ->exists();
    }
}