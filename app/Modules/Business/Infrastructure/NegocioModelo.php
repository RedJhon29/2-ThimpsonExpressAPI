/*====================ENCABEZADO====================
CLASE: NegocioModelo — modelo Eloquent para tabla core.negocios
ARCHIVO: app/Modules/Business/Infrastructure/NegocioModelo.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Mapea al tabla `core.negocios` en la base de datos.
SIGUE: convención de nombres snake_case para columnas, UUID para id.
ES Infrastructure: Puede usar Laravel/Eloquent.
VINCULADO A: core.negocios (tabla BD), app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
SI SE ALTERA: cambia el modelo de BD; afecta toda la persistencia de negocios
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: NegocioModelo - modelo Eloquent para la tabla core.negocios
 * DETALLES: Mapea al tabla `core.negocios` en la base de datos.
 *          Sigue la convención de nombres snake_case para columnas, UUID para id.
 *          Es Infrastructure, por lo que puede usar Laravel/Eloquent.
 *          Domain nunca importa este modelo directamente.
 * Relacionado con: app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
class NegocioModelo extends \Illuminate\Database\Eloquent\Model
{
    protected $table = 'core.negocios';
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

    /// Convertir a entidad de dominio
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