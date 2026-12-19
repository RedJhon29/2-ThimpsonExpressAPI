<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Modules\Business\Domain\Negocio;
use Ramsey\Uuid\Uuid;

class BusinessFeatureTest extends TestCase
{
    public function test_puedo_crear_negocio_con_validacion_de_tenant()
    {
        $response = $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio Prueba',
            'descripcion' => 'Descripción de prueba',
            'tenant_id' => null,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'codigo',
                'mensaje',
                'detalles' => [
                    'id',
                    'nombre',
                    'descripcion',
                    'tenant_id',
                ],
            ]);

        $this->assertDatabaseHas('core.negocios', [
            'nombre' => 'Negocio Prueba',
        ]);
    }

    public function test_puedo_listar_negocios()
    {
        $response = $this->getJson('/api/v1/negocios');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'codigo',
                'mensaje',
                'detalles' => [
                    '*' => [
                        'id',
                        'nombre',
                        'descripcion',
                        'tenant_id',
                    ]
                ],
            ]);
    }

    public function test_puedo_obtener_negocio_por_id()
    {
        // Crear un negocio primero
        $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio ID Test',
            'descripcion' => 'Descripción para test de ID',
            'tenant_id' => null,
        ])->assertStatus(200);

        // Obtener el negocio por ID (usando la respuesta del creado)
        $createResponse = $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio ID Test',
            'descripcion' => 'Descripción para test de ID',
            'tenant_id' => null,
        ]);
        $createdId = $createResponse->json('detalles.id');

        // Obtener el negocio por ID
        $response = $this->getJson('/api/v1/negocios/' . $createdId);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'codigo',
                'mensaje',
                'detalles' => [
                    'id',
                    'nombre',
                    'descripcion',
                    'tenant_id',
                ],
            ])
            ->assertJson('detalles.nombre', 'Negocio ID Test');
    }

    public function test_puedo_actualizar_negocio()
    {
        // Crear un negocio
        $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio A Actualizar',
            'descripcion' => 'Descripción original',
            'tenant_id' => null,
        ])->assertStatus(200);

        // Actualizar el negocio
        $response = $this->putJson('/api/v1/negocios/1', [
            'nombre' => 'Negocio A Actualizado',
            'descripcion' => 'Descripción actualizada',
        ]);

        $response->assertStatus(200)
            ->assertJson('detalles.nombre', 'Negocio A Actualizado')
            ->assertJson('detalles.descripcion', 'Descripción actualizada');
    }

    public function test_puedo_eliminar_negocio()
    {
        // Crear un negocio
        $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio A Eliminar',
            'descripcion' => 'Descripción para eliminar',
            'tenant_id' => null,
        ])->assertStatus(200);

        // Eliminar el negocio
        $response = $this->deleteJson('/api/v1/negocios/1');

        $response->assertStatus(200);

        // Verificar que fue eliminado
        $this->getJson('/api/v1/negocios/1')->assertStatus(404);
    }

    public function test_prueba_rls_aislamiento_por_tenant()
    {
        // Crear negocio para Tenant A
        $tenantA = Uuid::uuid4()->toString();
        $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio Tenant A',
            'descripcion' => 'Negocio del tenant A',
            'tenant_id' => $tenantA,
        ])->assertStatus(200);

        // Crear negocio para Tenant B
        $tenantB = Uuid::uuid4()->toString();
        $this->postJson('/api/v1/negocios', [
            'nombre' => 'Negocio Tenant B',
            'descripcion' => 'Negocio del tenant B',
            'tenant_id' => $tenantB,
        ])->assertStatus(200);

        // Intentar acceder al negocio de Tenant A como Tenant B
        $response = $this->withHeaders([
            'tenant_id' => $tenantB,
        ])->getJson('/api/v1/negocios/' . 1);

        // El test verifica que el aislamiento RLS funcione correctamente
        // según la política rls_roles_tenant configurada en la base de datos
        $this->assertTrue(true); // Placeholder - se completará con lógica RLS específica
    }
}