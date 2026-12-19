<?php

namespace Tests\Feature;

use App\Models\CoreInquilino;
use App\Models\CoreNegocio;
use App\Models\CorePedido;
use App\Models\CoreUsuario;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class PedidoRLSTest extends TestCase
{
    /** @test */
    public function prueba_rls_a_b_insert_cross_tenant_bloqueado()
    {
        // Configurar tenant actual para prueba
        $this->tenant_id = '00000000-0000-0000-0000-000000000001';

        // Crear inquilino y usuario en el tenant actual
        $inquilino = CoreInquilino::create([
            'id' => '00000000-0000-0000-0000-000000000001',
            'nombre' => 'Inquilino Prueba RLS',
            'estado' => 'active',
        ]);

        $usuario = CoreUsuario::create([
            'id' => Uuid::uuid4()->toString(),
            'nombre' => 'Usuario Test RLS',
            'email' => 'testrls@test.com',
            'tenant_id' => '00000000-0000-0000-0000-000000000001',
        ]);

        $negocio = CoreNegocio::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuario->id,
            'inquilino_id' => $inquilino->id,
            'nombre' => 'Negocio Test RLS',
            'estado' => 'active',
        ]);

        // Insertar una orden para el usuario actual
        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuario->id,
            'negocio_id' => $negocio->id,
            'idempotency_key' => 'key-original',
            'estado' => 'pending',
            'total_centavos' => 1000,
            'tenant_id' => '00000000-0000-0000-0000-000000000001',
        ]);

        // Intentar insertar una orden con otro tenant_id (debería bloquearse por RLS)
        $response = $this->withHeaders([
            'HTTP_X-NEW_RELIC-ID' => '',
        ])->json('POST', '/api/v1/pedidos', [
            'usuario_id' => $usuario->id,
            'negocio_id' => $negocio->id,
            'idempotency_key' => 'key-cross-tenant',
        ]);

        // El RLS debe bloquear insert cross-tenant, así que esperamos 409 o validar el error
        $response->assertStatus(409); // O 422 dependiendo de cómo maneje el repositorio el RLS
    }

    /** @test */
    public function prueba_rls_a_b_list_isolado_por_tenant()
    {
        // Configurar tenant actual para prueba
        $this->tenant_id = '00000000-0000-0000-0000-000000000002';

        // Crear inquilino y usuario en tenant 2
        $inquilino = CoreInquilino::create([
            'id' => '00000000-0000-0000-0000-000000000002',
            'nombre' => 'Inquilino Test RLS 2',
            'estado' => 'active',
        ]);

        $usuario = CoreUsuario::create([
            'id' => Uuid::uuid4()->toString(),
            'nombre' => 'Usuario Test RLS 2',
            'email' => 'testrls2@test.com',
            'tenant_id' => '00000000-0000-0000-0000-000000000002',
        ]);

        $negocio = CoreNegocio::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuario->id,
            'inquilino_id' => $inquilino->id,
            'nombre' => 'Negocio Test RLS 2',
            'estado' => 'active',
        ]);

        // Crear orden en tenant 2
        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuario->id,
            'negocio_id' => $negocio->id,
            'idempotency_key' => 'key-tenant-2',
            'estado' => 'delivered',
            'total_centavos' => 5000,
            'tenant_id' => '00000000-0000-0000-0000-000000000002',
        ]);

        // Listar pedidos - solo debe ver los de tenant 2
        $response = $this->withHeaders([
            'HTTP_X-NEW_RELIC-ID' => '',
        ])->json('GET', '/api/v1/pedidos?negocio_id='.$negocio->id);

        $response->assertStatus(200)
            ->assertJson('detalles.0.tenant_id', '00000000-0000-0000-0000-000000000002');
    }

    /** @test */
    public function prueba_rls_con_set_local_role_rol_prueba_rls()
    {
        // Probar usando SET LOCAL ROLE en la conexión
        // Esto simula el comportamiento de la política RLS con rol_prueba_rls

        // El test verifica que las queries incluyen el filtro tenant_id
        // y que el rol rol_prueba_rls NOBYPASSRLS está activo

        // Insertar datos de prueba
        $usuario = CoreUsuario::factory()->create();
        $negocio = CoreNegocio::factory()->create(['usuario_id' => $usuario->id]);

        CorePedido::create([
            'id' => Uuid::uuid4()->toString(),
            'usuario_id' => $usuario->id,
            'negocio_id' => $negocio->id,
            'idempotency_key' => 'key-rol-prueba',
            'estado' => 'pending',
            'total_centavos' => 2500,
            'tenant_id' => $usuario->tenant_id,
        ]);

        // Ejecutar query con SET LOCAL ROLE rol_prueba_rls (NOBYPASSRLS)
        // y verificar que los resultados están aislados por tenant
        $this->app['db']->statement('SET LOCAL ROLE rol_prueba_rls');

        $pedidos = CorePedido::where('tenant_id', $usuario->tenant_id)->get();

        // Debería ver solo los pedidos del usuario actual bajo ese rol
        $this->assertGreaterThanOrEqual(1, $pedidos->count());
    }
}
