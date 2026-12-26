<?php

namespace Tests\Feature;

use App\Models\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ScannerApiTest extends TestCase
{
    use RefreshDatabase;

    private function fakeCircl(): void
    {
        Http::fake([
            'vulnerability.circl.lu/*' => Http::response([
                'results' => [
                    'cvelistv5' => [
                        ['cve-2024-0001', [
                            'cveMetadata' => ['cveId' => 'CVE-2024-0001', 'datePublished' => '2024-01-02T00:00:00'],
                            'containers' => ['cna' => [
                                'metrics' => [['cvssV3_1' => ['baseScore' => 9.8]]],
                                'descriptions' => [['lang' => 'en', 'value' => 'Critical bug']],
                            ]],
                        ]],
                    ],
                    'nvd' => [
                        ['cve-2024-0002', [
                            'id' => 'CVE-2024-0002',
                            'published' => '2024-02-03T00:00:00',
                            'metrics' => ['cvssMetricV31' => [['cvssData' => ['baseScore' => 5.3]]]],
                            'descriptions' => [['lang' => 'en', 'value' => 'Medium bug']],
                        ]],
                    ],
                ],
            ]),
        ]);
    }

    public function test_lookup_uses_every_strategy_and_summarizes(): void
    {
        $this->fakeCircl();

        $this->getJson('/api/scan?vendor=PHP&product=php')
            ->assertOk()
            ->assertJsonPath('summary.total', 2)
            ->assertJsonPath('summary.critical', 1)
            ->assertJsonPath('summary.medium', 1)
            ->assertJsonPath('vulnerabilities.0.cve_id', 'CVE-2024-0001')
            ->assertJsonPath('vulnerabilities.0.cvss_score', 9.8)
            ->assertJsonPath('vulnerabilities.1.cvss_score', 5.3);
    }

    public function test_scan_asset_finds_the_asset_through_the_repository(): void
    {
        $this->fakeCircl();
        $asset = Asset::create(['vendor' => 'php', 'product' => 'php', 'version' => '8.3.0']);

        $this->getJson("/api/assets/{$asset->id}/scan")
            ->assertOk()
            ->assertJsonPath('asset.id', $asset->id);

        $this->getJson('/api/assets/999/scan')->assertNotFound();
    }

    public function test_lookup_retries_when_the_connection_to_circl_fails(): void
    {
        Http::fakeSequence('vulnerability.circl.lu/*')
            ->pushFailedConnection('Connection timed out')
            ->pushFailedConnection('Connection timed out')
            ->push(['results' => []]);

        $this->getJson('/api/scan?vendor=php&product=php')
            ->assertOk()
            ->assertJsonPath('summary.total', 0);

        Http::assertSentCount(3);
    }

    public function test_lookup_does_not_retry_when_circl_answers_with_an_error(): void
    {
        Http::fake(['vulnerability.circl.lu/*' => Http::response([], 500)]);

        $this->getJson('/api/scan?vendor=php&product=php')->assertStatus(502);

        Http::assertSentCount(1);
    }
}
