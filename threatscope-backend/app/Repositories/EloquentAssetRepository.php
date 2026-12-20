<?php

namespace App\Repositories;

use App\Models\Asset;
use App\Repositories\Contracts\AssetRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository Pattern: the Eloquent (MySQL) implementation.
 *
 * This is the only class that runs Eloquent queries for assets.
 */
class EloquentAssetRepository implements AssetRepositoryInterface
{
    public function all(): Collection
    {
        return Asset::query()->latest()->get();
    }

    public function findOrFail(int $id): Asset
    {
        return Asset::query()->findOrFail($id);
    }

    public function create(array $data): Asset
    {
        return Asset::query()->create($data);
    }

    public function update(Asset $asset, array $data): Asset
    {
        $asset->update($data);

        // refresh() throws ModelNotFoundException (a 404) if the row was
        // deleted in the meantime, instead of returning null like fresh().
        return $asset->refresh();
    }

    public function delete(Asset $asset): void
    {
        $asset->delete();
    }
}
