<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Repositories\Contracts\AssetRepositoryInterface;
use App\Repositories\EloquentAssetRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeAsset(array $overrides = []): Asset
    {
        return Asset::create(array_merge([
            'vendor' => 'php',
            'product' => 'php',
            'version' => '8.3.0',
            'status' => 'Active',
        ], $overrides));
    }

    public function test_the_interface_resolves_to_the_eloquent_repository(): void
    {
        $this->assertInstanceOf(
            EloquentAssetRepository::class,
            $this->app->make(AssetRepositoryInterface::class)
        );
    }

    public function test_index_lists_assets(): void
    {
        $this->makeAsset();
        $this->makeAsset(['vendor' => 'nginx', 'product' => 'nginx']);

        $this->getJson('/api/assets')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_store_normalizes_and_saves_an_asset(): void
    {
        $this->postJson('/api/assets', [
            'vendor' => '  Apache ',
            'product' => 'HTTP_Server',
            'version' => '2.4.58',
        ])
            ->assertCreated()
            ->assertJsonPath('data.vendor', 'apache')
            ->assertJsonPath('data.product', 'http_server');

        $this->assertDatabaseHas('assets', ['vendor' => 'apache', 'product' => 'http_server']);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->postJson('/api/assets', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vendor', 'product', 'version']);
    }

    public function test_show_returns_one_asset(): void
    {
        $asset = $this->makeAsset();

        $this->getJson("/api/assets/{$asset->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $asset->id);
    }

    public function test_show_returns_404_for_missing_or_bad_ids(): void
    {
        $this->getJson('/api/assets/999')->assertNotFound();
        $this->getJson('/api/assets/abc')->assertNotFound();
    }

    public function test_update_changes_an_asset(): void
    {
        $asset = $this->makeAsset();

        $this->putJson("/api/assets/{$asset->id}", ['status' => 'Retired'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Retired');
    }

    public function test_destroy_deletes_an_asset(): void
    {
        $asset = $this->makeAsset();

        $this->deleteJson("/api/assets/{$asset->id}")->assertOk();

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
    }

    public function test_repository_update_throws_not_found_if_the_row_was_deleted(): void
    {
        $asset = $this->makeAsset();
        DB::table('assets')->where('id', $asset->id)->delete();

        $this->expectException(ModelNotFoundException::class);

        $this->app->make(AssetRepositoryInterface::class)->update($asset, ['status' => 'Retired']);
    }
}
