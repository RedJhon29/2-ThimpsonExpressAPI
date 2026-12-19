<?php

namespace Tests\Feature;

use App\Models\CorePedido;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class PedidoFeatureTest extends TestCase
{
    /** @test */
    public function puede_crear_una_nueva_orden()
    {
        $usuarioId = Uuid::uuid4()->toString();
        $negocioId = Uuid::uuid4()->toString();

        // Insertar usuario y negocio de prueba en las tablas correspondientes
        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuarioId,
            'negocio_id' => $negocioId,
            'idempotency_key' => 'test-key-1',
            'estado' => 'pending',
            'total_centavos' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/pedidos', [
            'usuario_id' => $usuarioId,
            'negocio_id' => $negocioId,
            'idempotency_key' => 'test-key-1',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'codigo',
                'mensaje',
                'detalles' => [
                    'id',
                    'usuario_id',
                    'negocio_id',
                    'idempotency_key',
                    'estado',
                    'total_centavos',
                ],
            ]);
    }

    /** @test */
    public function no_debe_permitir_orden_duplicada_con_mismo_idempotency_key()
    {
        // Insertar una orden existente
        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => Uuid::uuid4()->toString(),
            'negocio_id' => Uuid::uuid4()->toString(),
            'idempotency_key' => 'key-ya-usada',
            'estado' => 'pending',
            'total_centavos' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/pedidos', [
            'usuario_id' => Uuid::uuid4()->toString(),
            'negocio_id' => Uuid::uuid4()->toString(),
            'idempotency_key' => 'key-ya-usada',
        ]);

        $response->assertStatus(409); // Conflict - idempotency key already exists
    }

    /** @test */
    public function puede_listar_pedidos_por_usuario()
    {
        $usuarioId = Uuid::uuid4()->toString();

        // Insertar varias órdenes para el mismo usuario
        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuarioId,
            'negocio_id' => Uuid::uuid4()->toString(),
            'idempotency_key' => 'key-1',
            'estado' => 'pending',
            'total_centavos' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuarioId,
            'negocio_id' => Uuid::uuid4()->toString(),
            'idempotency_key' => 'key-2',
            'estado' => 'shipped',
            'total_centavos' => 2000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/pedidos?usuario_id='.$usuarioId);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'codigo',
                'mensaje',
                'detalles' => [
                    '*' => [
                        'id',
                        'usuario_id',
                        'negocio_id',
                        'idempotency_key',
                        'estado',
                        'total_centavos',
                    ],
                ],
            ])
            ->assertJson('detalles.0.total_centavos', 1000)
            ->assertJson('detalles.1.total_centavos', 2000);
    }

    /** @test */
    public function puede_listar_pedidos_por_negocio()
    {
        $negocioId = Uuid::uuid4()->toString();
        $usuarioId = Uuid::uuid4()->toString();

        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuarioId,
            'negocio_id' => $negocioId,
            'idempotency_key' => 'key-business-1',
            'estado' => 'delivered',
            'total_centavos' => 5000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/pedidos?negocio_id='.$negocioId);

        $response->assertStatus(200)
            ->assertJson('detalles.0.negocio_id', $negocioId)
            ->assertJson('detalles.0.estado', 'delivered');
    }
}
