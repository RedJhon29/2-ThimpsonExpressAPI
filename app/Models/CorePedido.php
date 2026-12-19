<?php

/*====================ENCABEZADO====================
CLASE: CorePedido — modelo Eloquent para tabla orders.pedidos
ARCHIVO: app/Models/CorePedido.php
==================================================*/
use Illuminate\Database\Eloquent\Model;

/**
 * ENCABEZADERO: CorePedido — modelo Eloquent para tabla orders.pedidos
 * DETALLES: Mapea al tabla `orders.pedidos` en la base de datos PostgreSQL 18.3.
 * Sigue la convención de nombres snake_case para columnas, UUID para id.
 * ES Infrastructure: Puede usar Laravel/Eloquent, Domain nunca lo importa directamente.
 * VINCULADO A:
   - orders.pedidos (tabla base de datos, schema orders)
   - app.tenant_id (contexto de multi-tenencia, filtro obligatorio en todas las queries)
   - core.usuarios (tabla de usuarios, FK usuario_id)
   - core.negocios (tabla de negocios, FK negocio_id)
   - RLS policies (políticas de seguridad a nivel de fila; este modelo debe operar siempre con filtro tenant_id)
 SI SE ALTERA: Cambiar este modelo afecta toda la persistencia de pedidos.
TODAS las migraciones nuevas deben tener down() implementado. Si se añade un nuevo campo o índice, down() debe reflejar el reverse correspondiente.
==================================================*/

namespace App\Models;

use App\Modules\Orders\Domain\Pedido;
use Illuminate\Database\Eloquent\Model;

class CorePedido extends Model
{
    protected $table = 'orders.pedidos';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'usuario_id', 'negocio_id', 'servicio_id', 'idempotency_key',
        'estado', 'total_centavos', 'direccion_entrega', 'telefono_contacto',
        'tenant_id',
    ];

    protected $casts = [
        'id' => 'string',
        'usuario_id' => 'string',
        'negocio_id' => 'string',
        'servicio_id' => 'string',
        'tenant_id' => 'string',
        'total_centavos' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    /**
     * Convertir a entidad de dominio Pedido.
     *
     * @return Pedido Entidad de dominio convertida
     *
     * Flujo:
     * 1. Tomar los atributos del modelo Eloquent
     * 2. Llamar a Pedido::fromArray() con los datos
     * 3. Retornar entidad Pedido lista para ser usada en Application/Domain layer
     *
     * Este es el puente único entre Infrastructure (Eloquent) y Domain (lógica pura).
     * Domain nunca importa este modelo directamente; siempre pasa por estaConversión.
     */
    public function toDomain(): Pedido
    {
        return Pedido::fromArray([
            'id' => $this->id,
            'usuario_id' => $this->usuario_id,
            'negocio_id' => $this->negocio_id,
            'servicio_id' => $this->servicio_id,
            'idempotency_key' => $this->idempotency_key,
            'estado' => $this->estado,
            'total_centavos' => $this->total_centavos,
            'direccion_entrega' => $this->direccion_entrega,
            'telefono_contacto' => $this->telefono_contacto,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ]);
    }
}
