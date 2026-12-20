<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Repositories\Contracts\AssetRepositoryInterface;
use Illuminate\Http\JsonResponse;

/**
 * Handles HTTP for the asset watchlist. All data access goes through
 * AssetRepositoryInterface (Repository Pattern), injected by Laravel.
 */
class AssetController extends Controller
{
    public function __construct(
        private readonly AssetRepositoryInterface $assets,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->assets->all(),
        ], 200);
    }

    public function store(StoreAssetRequest $request): JsonResponse
    {
        $asset = $this->assets->create($request->validated());

        return response()->json([
            'message' => 'Asset added to watchlist.',
            'data' => $asset,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->assets->findOrFail($id),
        ], 200);
    }

    public function update(UpdateAssetRequest $request, int $id): JsonResponse
    {
        $asset = $this->assets->update(
            $this->assets->findOrFail($id),
            $request->validated()
        );

        return response()->json([
            'message' => 'Asset updated successfully.',
            'data' => $asset,
        ], 200);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->assets->delete($this->assets->findOrFail($id));

        return response()->json([
            'message' => 'Asset removed from watchlist.',
        ], 200);
    }
}
