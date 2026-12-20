<?php

namespace App\Repositories\Contracts;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository Pattern: the contract for every way of storing assets.
 *
 * Controllers depend on this interface, never on Eloquent or a database
 * directly. The concrete class is chosen in AppServiceProvider, so the
 * storage can change (MySQL, another ORM, an in-memory fake for tests)
 * without touching the controllers.
 */
interface AssetRepositoryInterface
{
    /** @return Collection<int, Asset> newest first */
    public function all(): Collection;

    /** Find one asset or throw a 404 ModelNotFoundException. */
    public function findOrFail(int $id): Asset;

    public function create(array $data): Asset;

    public function update(Asset $asset, array $data): Asset;

    public function delete(Asset $asset): void;
}
