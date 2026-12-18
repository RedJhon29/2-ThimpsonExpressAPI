/*====================ENCABEZADO====================
CLASE: CoreUsuario — modelo Eloquent para tabla core.usuarios
ARCHIVO: app/Models/CoreUsuario.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Mapea al tabla `core.usuarios` existente en la base de datos E01.
USA: conexión pgsql y el schema `core`. Sigue convención snake_case.
ES Infrastructure: Puede usar Laravel/Eloquent, Domain nunca lo importa.
VINCULADO A: core.usuarios (tabla BD), app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
SI SE ALTERA: cambia el modelo de BD; afecta todo el CRUD de usuarios
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: CoreUsuario - modelo Eloquent para la tabla core.usuarios
 * DETALLES: Mapea al tabla `core.usuarios` existente en la base de datos E01.
 *          Usa conexión pgsql y el schema `core`. Sigue la convención de nombres
 *          snake_case para columnas, UUID para id.
 *          Es Infrastructure, por lo que puede usar Laravel/Eloquent.
 *          Domain nunca importa este modelo directamente.
 * Relacionado con: app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php,
 *                core.usuarios (tabla existente en BD E01)
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * @property-read \App\Modules\Identity\Domain\Usuario $usuarioRelacionado
 */
class CoreUsuario extends \Illuminate\Database\Eloquent\Model
{
    protected $table = 'core.usuarios';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $keyType = 'string';

    protected $fillable = [
        'id', 'nombre', 'email', 'telefono', 'rol', 'tenant_id',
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

    public function getAuthPassword(): ?string
    {
        // Los passwords se almacenan como hash en la BD
        return $this->password_hash ?? null;
    }

    public function setPasswordAttribute($value): void
    {
        $this->password_hash = password_hash($value, PASSWORD_BCRYPT);
    }

    /// Relación con el modelo de dominio (evita que Domain importe Infrastructure)
    /// Esta propiedad se usa desde el Application layer mediante el repositorio
    public function toDomain(): \App\Modules\Identity\Domain\Usuario
    {
        return \App\Modules\Identity\Domain\Usuario::fromArray([
            'id' => $this->id,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'telefono' => $this->telefono ?? '',
            'rol' => $this->rol,
            'tenant_id' => $this->tenant_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);
    }
}