/*====================ENCABEZADO====================
CLASE: NegocioRepository — Interfaz del repositorio del dominio
ARCHIVO: app/Modules/Business/Domain/NegocioRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Define el contrato para obtener y almacenar negocios.
PURE: Domain nunca importa Laravel, Eloquent, HTTP, UI.
VINCULADO A: app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
SI SE ALTERA: cambia el contrato del repositorio; afecta todos los implementadores
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: NegocioRepository - Interfaz del repositorio del dominio
 * DETALLES: Define el contrato para obtener y almacenar negocios.
 *          Domain nunca importa Laravel, Eloquent, HTTP, UI.
 *          La implementación concreta vive en Infrastructure.
 * Relacionado con: app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
interface NegocioRepository
{
    public function find(string $id): ?Negocio;

    public function save(Negocio $negocio): Negocio;

    public function existsWithNit(string $nit): bool;

    public function listarPorTenant(string $tenant_id): collection;
}