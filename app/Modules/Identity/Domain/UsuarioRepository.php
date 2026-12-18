/*====================ENCABEZADO====================
CLASE: UsuarioRepository — Interfaz del repositorio del dominio
ARCHIVO: app/Modules/Identity/Domain/UsuarioRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Define el contrato para obtener y almacenar usuarios.
PURE: Domain nunca importa Laravel, Eloquent, HTTP, UI.
VINCULADO A: app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
SI SE ALTERA: cambia el contrato del repositorio; afecta todos los implementadores
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: UsuarioRepository - Interfaz del repositorio del dominio
 * DETALLES: Define el contrato para obtener y almacenar usuarios.
 *          Domain nunca importa Laravel, Eloquent, HTTP, UI.
 *          La implementación concreta vive en Infrastructure.
 * Relacionado con: app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
interface UsuarioRepository
{
    public function findByEmail(string $email): ?Usuario;

    public function save(Usuario $usuario): void;

    public function existsWithEmail(string $email): bool;
}