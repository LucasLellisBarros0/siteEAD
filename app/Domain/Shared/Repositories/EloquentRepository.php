<?php

declare(strict_types=1);

namespace App\Domain\Shared\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Generic Eloquent implementation of {@see CrudRepository}. Aggregate
 * repositories extend this to inherit plain CRUD and only add the query
 * methods specific to their domain (keeps OCP: extend, don't modify).
 *
 * @template TModel of Model
 * @implements CrudRepository<TModel>
 */
abstract class EloquentRepository implements CrudRepository
{
    /** @return class-string<TModel> */
    abstract protected function modelClass(): string;

    protected function query()
    {
        $class = $this->modelClass();

        return $class::query();
    }

    public function all(): Collection
    {
        return $this->query()->get();
    }

    public function find(int|string $id): ?Model
    {
        return $this->query()->find($id);
    }

    public function create(array $attributes): Model
    {
        $class = $this->modelClass();

        return $class::create($attributes);
    }

    public function update(int|string $id, array $attributes): Model
    {
        $model = $this->query()->findOrFail($id);
        $model->update($attributes);

        return $model;
    }

    public function delete(int|string $id): bool
    {
        return (bool) $this->query()->whereKey($id)->delete();
    }
}
