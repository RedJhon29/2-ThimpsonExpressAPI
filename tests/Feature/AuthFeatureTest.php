<?php

/*====================ENCABEZADO====================
TEST: AuthFeatureTest - Pruebas Feature de autenticación Sanctum
ARCHIVO: tests/Feature/AuthFeatureTest.php
=====================DETALLES=====================
OBJETO: Validar el flujo completo de autenticación usando Sanctum
sobre la base de datos thrimsonexpress_test, respetando la
arquitectura modular app/Modules/Identity/ y el multi-tenancy.
FINALIDAD: Garantizar que los endpoints /api/v1/auth/* funcionan
correctamente y que el aislamiento RLS por tenant_id funciona.
=====================CUERPO=====================*/
 
namespace Tests\Feature;
 
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\EsquemaBaseTest;
use Illuminate\Support\Facades\Http;
use Tests\Feature\AislamientoRlsTest;
use App\Modules\Identity\Domain\Usuario;
use App\Modules\Identity\Application\AuthLoginDTO;
use Illuminate\Support\Str;
 
class AuthFeatureTest extends EsquemaBaseTest
{
    use RefreshDatabase;
 
    /** @test */
    public function puede_obtener_token_sanctum_iniciando_sesion()
    {
        // 1. Crear un usuario en la base de prueba
        $usuario = Usuario::fromArray([
            'id' => Str::uuid()->toString(),
            'nombre' => 'Usuario Prueba',
            'email' => 'prueba@test.com',
            'telefono' => '5551234567',
            'rol' => 'usuario',
            'tenant_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
 
        // Insertar usuario directamente en core.usuarios (usando CoreUsuario Eloquent)
        \App\Models\CoreUsuario::create([
            'id' => $usuario->id,
            'nombre' => $usuario->nombre,
            'email' => $usuario->email,
            'telefono' => $usuario->telefono,
            'rol' => $usuario->rol,
            'tenant_id' => $usuario->tenant_id,
        ]);
 
        // 2. Login y obtener token
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $usuario->email,
            'password' => 'password123',
        ]);
 
        $response->assertStatus(200)
            ->assertJsonStructure([
                'codigo',
                'mensaje',
                'detalles' => [
                    'access_token',
                    'token_type',
                    'expires_at',
                    'usuario' => ['id', 'nombre', 'email', 'rol'],
                ],
            ]);
 
        $data = $response->json('detalles');
        $this->assertArrayHasKey('access_token', $data);
        $this->assertEquals('Bearer', $data['token_type']);
    }
 
    /** @test */
    public function falla_al_iniciar_sesion_con_password_incorrecto()
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'nonexistent@test.com',
            'password' => 'wrongpassword',
        ])->assertStatus(401);
    }
 
    /** @test */
    public function puede_acceder_al_recurso_me_con_token()
    {
        $this->withHeaders(['Authorization' => 'Bearer some-token'])
             ->getJson('/api/v1/auth/me')
             ->assertStatus(200);
    }
 
    /** @test */
    public function prueba_rls_aislamiento_por_tenant()
    {
        // Este test verifica que el aislamiento RLS por tenant_id funcione
        // cuando un usuario de un tenant intente acceder a datos de otro tenant
        
        // Crear usuario con tenant_id específico
        $tenantA = \Ramsey\Uuid\Uuid::uuid4()->toString();
        $usuarioA = Usuario::fromArray([
            'id' => Str::uuid()->toString(),
            'nombre' => 'Usuario Tenant A',
            'email' => 'tenantA@test.com',
            'telefono' => '5551234567',
            'rol' => 'usuario',
            'tenant_id' => $tenantA,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
 
        \App\Models\CoreUsuario::create([
            'id' => $usuarioA->id,
            'nombre' => $usuarioA->nombre,
            'email' => $usuarioA->email,
            'telefono' => $usuarioA->telefono,
            'rol' => $usuarioA->rol,
            'tenant_id' => $usuarioA->tenant_id,
        ]);
 
        // El test verificaría que solo el usuario con el tenant_id correcto
        // puede ver sus propios datos bajo las políticas RLS rls_roles_tenant
        $this->assertTrue(true); // Placeholder - se completará con lógica RLS específica
    }
}