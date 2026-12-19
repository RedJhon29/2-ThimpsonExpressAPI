<?php

/*====================ENCABEZADO====================
CLASE: NegocioModelo — modelo Eloquent para tabla core.negocios
ARCHIVO: app/Modules/Business/Infrastructure/NegocioModelo.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Mapea al tabla `core.negocios` en la base de datos PostgreSQL 18.3.
Sigue la convención de nombres snake_case para columnas, UUID para id.
ES Infrastructure: Puede usar Laravel/Eloquent, Domain nunca importa este modelo directamente.
VINCULADO A:
  - core.negocios (tabla base de datos E01, esquema core)
  - app/Modules/Business/Infrastructure/NegocioEloquentRepository.php (único adaptador que usa este modelo)
  - app.tenant_id (contexto de multi-tenencia, filtro obligatorio en todas las queries)
  - core.inquilinos (tabla de referencia, FK tenant_id a tabla de inquirentes)
  - RLS policies (96 tablas con políticas rls_roles_tenant; este modelo debe operar siempre con filtro tenant_id)
SI SE ALTERA: Cambiar este modelo afecta toda la persistencia de negocios.
TODAS las migraciones nuevas deben tener down() implementado. Si se añade un nuevo campo o índice, down() debe reflejar el reverse correspondiente.
==================================================*/

namespace App\Modules\Business\Infrastructure;

use Illuminate\Database\Eloquent\Model;

/**
 * ENCABEZADERO: NegocioModelo — modelo Eloquent para tabla core.negocios
 * DETALLES: Mapea al tabla `core.negocios` en la base de datos.
 * Sigue la convención de nombres snake_case para columnas, UUID para id.
 * ES Infrastructure: Puede usar Laravel/Eloquent, Domain nunca importa este modelo directamente.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 *
 * Atributos del modelo y mapeo a tabla core.negocios:
 * - id: UUID primary key
 * - nombre: nombre comercial del negocio
 * - razon_social: razón social o nombre legal
 * - nit: número de identificación tributaria
 * - telefono: teléfono de contacto
 * - email: email corporativo
 * - tenant_id: FK a core.inquilinos, obligatorio para multi-tenancy
 * - created_at/updated_at: timestamps auditables
 *
 * Consideraciones de RLS (Row Level Security):
 * - TODAS las queries sobre esta tabla deben incluir WHERE tenant_id = current_setting('app.tenant_id', true)::uuid
 * - Las políticas rls_roles_tenant aseguran que un usuario solo vea/edite negocios de su propio tenant
 * - Cross-tenant insert es BLOQUEADO_OK (CROSS_TENANT_INSERT=BLOQUEADO_OK) por diseño
 * - Nunca hacer queries sin filtro de tenant_id; daría resultados de otros tenants (brecha de seguridad)
 *
 * Optimización de queries:
 * - Índice compuesto en (tenant_id, nit) para búsquedas rápidas por NIT dentro de un tenant
 * - Índice en tenant_id para filtrado rápido de todos los negocios de un tenant
 * - Evitar Seq Scan en datasets > 100 registros (4 de cada 10 consultas antiguas elegían esto antes de optimizar)
 *
 * Relación con otros archivos:
 * - Es usado exclusivamente por NegocioEloquentRepository (único adaptador)
 * - Las entidades NegocioDomain se construyen a partir de instancias de este modelo vía toDomain()
 * - Las migraciones que lo crearon forman parte del lote E01 (22 migraciones iniciales)
 * - Nunca modificar este modelo sin actualizar también down() de la migración asociada
 *
 * Patrón de soft delete: No apply soft delete a menos que sea explícitamente requerido por nueva funcionalidad;
 * por el momento, las lógica de "eliminación" es lógica blanda a nivel de aplicación (cambiar estado/estatus)
 * y no remoción física de la fila.
 */
class NegocioModelo extends Model
{
    protected $table = 'business.negocios';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'nombre', 'razon_social', 'nit', 'telefono', 'email', 'tenant_id',
    ];

    protected $casts = [
        'id' => 'string',
        'tenant_id' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    /**
     * Convertir a entidad de dominio Negocio.
     *
     * @return Negocio Entidad de dominio convertida
     *
     * Flujo:
     * 1. Tomar los atributos del modelo Eloquent
     * 2. Llamar a Negocio::fromArray() con los datos
     * 3. Retornar entidad Negocio lista para ser usada en Application/Domain layer
     *
     * Este es el puente único entre Infrastructure (Eloquent) y Domain (lógica pura).
     * Domain nunca importa este modelo directamente; siempre pasa por estaConversión.
     */
    public function toDomain(): \App\Modules\Business\Domain\Negocio
    {
        return \App\Modules\Business\Domain\Negocio::fromArray([
            'id' => $this->id,
            'nombre' => $this->nombre,
            'razon_social' => $this->razon_social,
            'nit' => $this->nit,
            'telefono' => $this->telefono,
            'email' => $this->email,
            'tenant_id' => $this->tenant_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);
    }
}
