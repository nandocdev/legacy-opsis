<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Identity;

/**
 * Contrato de lectura de usuarios para consumidores cross-module.
 *
 * Permite validar/existir usuarios sin acoplar al modelo Eloquent User.
 */
interface UserLookupInterface
{
    public function exists(int|string $userId): bool;

    public function find(int|string $userId): ?UserInterface;
}
