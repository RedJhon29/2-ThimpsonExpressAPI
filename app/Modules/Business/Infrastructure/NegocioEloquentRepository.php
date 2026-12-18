/*====================ENCABEZADO====================
CLASE: NegocioEloquentRepository — Implementación Eloquent del repositorio
ARCHIVO: app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Adaptador que usa Eloquent ORM para interactuar con core.negocios.
PUEDE: Importar Application y Domain, pero Domain nunca importa Infrastructure.
SÓLO CAPA: Esta es la única que toca la base de datos directamente.
VINCULADO A: app/Modules/Business/Domain/NegocioRepository.php,
           core.negocios (tabla en BD)
SI SE ALTERA: cambia el adaptador de BD; afecta todo el CRUD de negocios
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: NegocioEloquentRepository - Implementación Eloquent del repositorio
 * DETALLES: Adaptador que usa Eloquent ORM para interactuar con core.negocios.
 *          Puede importar Application y Domain, pero Domain nunca importa Infrastructure.
 *          Esta es la única capa que toca la base de datos directamente.
 * Relacionado con: app/Modules/Business/Domain/NegocioRepository.php,
 *                app/Modules/Business/Domain/Negocio.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
class NegocioEloquentRepository implements NegocioRepository
{
    public function find(string $id): ?Negocio
    {
        $model = \App\Modules\Business\Infrastructure\NegocioModelo::where('id', $id)->first();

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
        $tenant = app('tenant_id');
        return \App\Modules\Business\Infrastructure\NegocioModelo::where('nit', $nit)
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant, '!=', null))
            ->exists();
    }

    public function listarPorTenant(string $tenant_id): collection
    {
        return \App\Modules\Business\Infrastructure\NegocioModelo::where('tenant_id', $tenant_id)
            ->get();
    }
}