<?php

declare(strict_types=1);

namespace App\Domain\Shared\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Narrow contract every aggregate repository depends on (ISP): only the
 * operations consumers actually need. Aggregate-specific interfaces extend
 * this and add their own query methods (search, forCategory, ...).
 *
 * @template TModel of Model
 */
interface CrudRepository
{
    /** @return Collection<int, TModel> */
    public function all(): Collection;

    /** @return TModel|null */
    public function find(int|string $id): ?Model;

    /** @return TModel */
    public function create(array $attributes): Model;

    /** @return TModel */
    public function update(int|string $id, array $attributes): Model;

    public function delete(int|string $id): bool;
}
