/*====================ENCABEZADO====================
CLASE: UsuarioRepository — Interfaz del repositorio del dominio del módulo Identity
ARCHIVO: app/Modules/Identity/Domain/UsuarioRepository.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Define el contrato (interfaz) para el repositorio de usuarios en la capa Domain.
PURE: Domain layer, NUNCA importa Laravel, Eloquent, HTTP, UI ni ningún framework.
Es el contrato que las capas superiores (Application) dependen, no al revés.
VINCULADO A: 
  - app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php (implementación concreta que satisface este contrato)
  - app/Modules/Identity/Domain/Usuario.php (entidad que el repositorio debe poder obtener y guardar)
  - app/Modules/Identity/Application/AuthUseCase.php (usa este repositorio inyectado por dependecny injection)
  - Cualquier clase que necesite operar sobre entidades Usuario sin saber de bases de datos o Eloquent
SI SE ALTERA: Cambiar la interfaz del repositorio rompe el contrato de dependency injection en todas las clases que lo tengan inyectado (principalmente AuthUseCase). Cualquier nuevo método añadido aquí debe ser implementado por la clase Infrastructure correspondiente (UsuarioEloquentRepository) o quedaría como método abstracto no implementado, causando error en tiempo de ejecución. El principio de inversión de dependencias (DIP) establece que dependan de abstracciones, no de concretos.
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: UsuarioRepository - Interfaz del repositorio del dominio
 * DETALLES: Define el contrato para obtener y almacenar usuarios en la capa Domain.
 * ES PURE: Domain layer puro, no sabe nada de bases de datos, Eloquent, HTTP ni frameworks.
 * Este es el contrato que las capas superiores (Application) dependen por invención de dependencia.
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 * 
 * Principio aplicado: Inversión de Dependencias (Dependency Inversion Principle - DIP)
 * - Las capas Application e Infrastructure dependen de esta abstracción en Domain
 * - Domain nunca depende de Application o Infrastructure
 * - Esto permite cambiar la implementación del repositorio (ej. cambiar de Eloquent a otro ORM)
 *   sin modificar el código de la capa Application, siempre y cuando se mantenga la firma de los métodos
 * 
 * Métodos del contrato:
 * - findByEmail(string $email): ?Usuario → Recuperar un usuario por su email
 * - save(Usuario $usuario): void → Persistir un usuario (insert o update)
 * - existsWithEmail(string $email): bool → Verificar si ya existe un usuario con ese email
 * 
 * Implementaciones concretas:
 * - app/Modules/Identity/Infrastructure/UsuarioEloquentRepository.php (usa Eloquent ORM)
 * - Futuras implementaciones podrían usar: Doctrine, raw PDO, o cualquier otro ORM
 * 
 * Restricciones:
 * - NUNCA agregar métodos que usen Query Builder, Eloquent, o facades de Laravel aquí
 * - NUNCA importar classes de Laravel o PHP en esta capa
 * - La firma de los métodos debe ser consistente con lo que espera AuthUseCase
 */
interface UsuarioRepository
{
    /**
     * Recuperar un usuario por su email.
     *
     * @param string $email Email del usuario a buscar
     * @return Usuario|null Entidad Usuario si se encuentra, null si no existe
     * 
     * Nota: Esta es la firma esperada por AuthUseCase::execute(). Cualquier cambio aquí
     * debe actualizar también AuthUseCase si se modifica la firma.
     */
    public function findByEmail(string $email): ?Usuario;

    /**
     * Persistir un usuario en la base de datos.
     *
     * @param Usuario $usuario EntidadUsuario a guardar
     * @return void
     * 
     * Nota: La implementación decide si es INSERT o UPDATE basándose en si el usuario
     * ya tiene ID asignado (new vs existing).
     */
    public function save(Usuario $usuario): void;

    /**
     * Verificar si ya existe un usuario con el email proporcionado.
     *
     * @param string $email Email a verificar
     * @return bool true si ya existe, false si no
     * 
     * Usado antes de crear un nuevo usuario para evitar duplicados.
     * La verificación considera el tenant_id para multi-tenancy.
     */
    public function existsWithEmail(string $email): bool;
}