/*====================ENCABEZADO====================
CLASE: NegocioUseCase — Caso de uso para operaciones Business
ARCHIVO: app/Modules/Business/Application/NegocioUseCase.php
==================================================*/

/*=====================DETALLES=====================
QUÉ HACE: Orquesta el CRUD de negocios usando el repositorio.
COORDINA: Entre Domain (Negocio) e Infrastructure (repositorio).
PURE: Use case, sin importar Laravel, Eloquent, HTTP ni UI.
VINCULADO A: app/Modules/Business/Domain/Negocio.php,
           app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
SI SE ALTERA: cambia el flujo de CRUD de negocios; afecta endpoints y reportes
FECHA: 2026-12-18 | LUGAR: Ocotal, Nueva Segovia | ESCRITO POR: ING. DENIS MANUEL LÓPEZ MOLINA.
==================================================*/

/*================CUERPO DEL CÓDIGO=================*/
<?php

/**
 * ENCABEZADERO: NegocioUseCase - Caso de uso para operaciones Business
 * DETALLES: Orquesta el CRUD de negocios usando el repositorio.
 *          Coordina entre Domain (Negocio) e Infrastructure (repositorio).
 *          Pure use case, sin importar Laravel, Eloquent, HTTP ni UI.
 * Relacionado con: app/Modules/Business/Domain/Negocio.php,
 *                app/Modules/Business/Infrastructure/NegocioEloquentRepository.php
 * AUTOR: Ingeniería de Plataforma
 * FECHA: 2026-12-18
 */
final class NegocioUseCase
{
    public function __construct(
        private readonly NegocioRepository $repository,
    ) {}

    public function crear(NegocioDTO $dto): Negocio
    {
        // Verificar que el nit no esté duplicado
        if ($this->repository->existsWithNit($dto->nit)) {
            throw new \Exception('Ya existe un negocio con ese NIT', 409);
        }

        $negocio = $this->repository->save(
            Negocio::fromArray([
                'id' => uniqid('neg_', true),
                'nombre' => $dto->nombre,
                'razon_social' => $dto->razon_social,
                'nit' => $dto->nit,
                'telefono' => $dto->telefono,
                'email' => $dto->email,
                'tenant_id' => app('tenant_id'), // Viene del middleware
            ])
        );

        return $negocio;
    }

    public function actualizar(string $id, NegocioDTO $dto): Negocio
    {
        $negocio = $this->repository->find($id);

        if (! $negocio) {
            throw new \Exception('Negocio no encontrado', 404);
        }

        $negocio = $this->repository->save(
            Negocio::fromArray([
                'id' => $id,
                'nombre' => $dto->nombre,
                'razon_social' => $dto->razon_social,
                'nit' => $dto->nit,
                'telefono' => $dto->telefono,
                'email' => $dto->email,
                'tenant_id' => $negocio->tenant_id, // Mantener el tenant original
            ])
        );

        return $negocio;
    }

    public function obtener(string $id): ?Negocio
    {
        return $this->repository->find($id);
    }

    public function listarPorTenant(): array
    {
        return array_map(
            fn ($n) => $n->toArray(),
            $this->repository->listarPorTenant(app('tenant_id'))
        );
    }
}