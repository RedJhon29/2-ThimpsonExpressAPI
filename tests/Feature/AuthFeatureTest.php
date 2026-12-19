<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthFeatureTest extends TestCase
{
    /** @test */
    public function test_de_login_con_sanctum()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'test@test.com',
            'password' => 'password',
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
    }
}
