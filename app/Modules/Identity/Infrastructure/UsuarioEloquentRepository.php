/*====================ENCABEZADO====================
CLASE: UsuarioEloquentRepository — Implementación Eloquent del repositorio
ARCHIVO: app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Adaptador que usa Eloquent ORM para interactuar con core.usuarios.
PUEDE: Importar Application y Domain, pero Domain nunca importa Infrastructure.
SÓLO CAPA: Esta es la única que toca la base de datos directamente.
VINCULADO A: app/Modules/Identity/Domain/UsuarioRepository.php,
           app/Models/CoreUsuario.php (ahora en app/Models)
SI SE ALTERA: cambia el adaptador de BD; afecta todo el flujo de persistencia
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: UsuarioEloquentRepository - Implementación Eloquent del repositorio
 * DETALLES: Adaptador que usa Eloquent ORM para interactuar con core.usuarios.
 *          Puede importar Application y Domain, pero Domain nunca importa Infrastructure.
 *          Esta es la única capa que toca la base de datos directamente.
 * Relacionado con: app/Modules/Identity/Domain/UsuarioRepository.php,
 *                app/Models/CoreUsuario.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
class UsuarioEloquentRepository implements UsuarioRepository
{
    public function findByEmail(string $email): ?Usuario
    {
        $model = \App\Models\CoreUsuario::where('email', $email)->first();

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
        return \App\Models\CoreUsuario::where('email', $email)->exists();
    }
}