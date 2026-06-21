<?php

/**
 * Test di feature per il flusso configurazione PC e generazione preventivi.
 * Verifica creazione build compatibile, aggiornamento righe e export quote.
 */

namespace Tests\Feature;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\BuildItem;
use App\Models\Category;
use App\Models\Component;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BuildAndQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_compatible_build_and_generate_quote(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $cpuCategory = Category::create(['name' => 'CPU', 'slug' => 'cpu']);
        $motherboardCategory = Category::create(['name' => 'Motherboard', 'slug' => 'motherboard']);
        $ramCategory = Category::create(['name' => 'RAM', 'slug' => 'ram']);
        $psuCategory = Category::create(['name' => 'PSU', 'slug' => 'psu']);

        $cpu = Component::create([
            'category_id' => $cpuCategory->id,
            'name' => 'Test CPU',
            'sku' => 'TEST-CPU-1',
            'price' => 200,
            'watt' => 95,
            'brand' => 'TestBrand',
            'attributes' => ['socket' => 'LGA1700'],
        ]);
        $motherboard = Component::create([
            'category_id' => $motherboardCategory->id,
            'name' => 'Test MB',
            'sku' => 'TEST-MB-1',
            'price' => 250,
            'watt' => 15,
            'brand' => 'TestBrand',
            'attributes' => ['socket' => 'LGA1700', 'ram_type' => 'DDR5'],
        ]);
        $ram = Component::create([
            'category_id' => $ramCategory->id,
            'name' => 'Test RAM',
            'sku' => 'TEST-RAM-1',
            'price' => 150,
            'watt' => 10,
            'brand' => 'TestBrand',
            'attributes' => ['type' => 'DDR5'],
        ]);
        $psu = Component::create([
            'category_id' => $psuCategory->id,
            'name' => '650W PSU',
            'sku' => 'TEST-PSU-650',
            'price' => 120,
            'watt' => 0,
            'brand' => 'TestBrand',
            'attributes' => ['wattage' => '650W'],
        ]);

        $payload = [
            'name' => 'Build compatibile',
            'items' => [
                ['component_id' => $cpu->id, 'quantity' => 1],
                ['component_id' => $motherboard->id, 'quantity' => 1],
                ['component_id' => $ram->id, 'quantity' => 2],
                ['component_id' => $psu->id, 'quantity' => 1],
            ],
        ];

        $response = $this->postJson('/api/builds', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('compatibility.errors', []);
        $response->assertJsonPath('compatibility.warnings', []);
        $response->assertJsonPath('total_price', '870.00');

        $buildId = $response->json('id');

        $quoteResponse = $this->postJson("/api/builds/{$buildId}/quote");
        $quoteResponse->assertStatus(201);
        $quoteResponse->assertJsonPath('price', '870.00');
    }

    public function test_user_can_preview_build_without_persisting(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $this->seed(\Database\Seeders\CategorySeeder::class);

        $cpuCategory = Category::where('slug', 'cpu')->firstOrFail();
        $cpu = Component::create([
            'category_id' => $cpuCategory->id,
            'name' => 'Preview CPU',
            'sku' => 'PREVIEW-CPU',
            'price' => 199.99,
            'watt' => 65,
            'brand' => 'TestBrand',
            'attributes' => ['socket' => 'AM5'],
        ]);

        $emptyPreview = $this->postJson('/api/builds/preview', ['items' => []]);
        $emptyPreview->assertOk()
            ->assertJsonPath('total_price', '0.00')
            ->assertJsonPath('total_watt', 0)
            ->assertJsonPath('compatibility.errors', []);

        $preview = $this->postJson('/api/builds/preview', [
            'items' => [
                ['component_id' => $cpu->id, 'quantity' => 1],
            ],
        ]);

        $preview->assertOk()
            ->assertJsonPath('total_price', '199.99')
            ->assertJsonPath('total_watt', 65)
            ->assertJsonPath('compatibility.errors', [])
            ->assertJsonPath('compatibility.warnings', [])
            ->assertJsonStructure([
                'compatibility' => ['errors', 'warnings', 'total_watt', 'psu_capacity'],
                'completeness' => [
                    'missing_required',
                    'missing_optional',
                    'mounted_count',
                    'is_partial',
                    'is_complete',
                ],
            ]);

        $missingRequired = collect($preview->json('completeness.missing_required'))->pluck('slug')->all();
        $this->assertContains('psu', $missingRequired);
        $this->assertSame(1, $preview->json('completeness.mounted_count'));
        $this->assertTrue($preview->json('completeness.is_partial'));
        $this->assertFalse($preview->json('completeness.is_complete'));

        $this->assertDatabaseCount('builds', 0);
    }

    public function test_user_can_compare_exactly_two_builds(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $buildOne = Build::create([
            'user_id' => $user->id,
            'name' => 'Build A',
            'status' => BuildStatus::Saved,
            'total_price' => 100,
            'total_watt' => 50,
        ]);
        $buildTwo = Build::create([
            'user_id' => $user->id,
            'name' => 'Build B',
            'status' => BuildStatus::Saved,
            'total_price' => 200,
            'total_watt' => 75,
        ]);

        $response = $this->postJson('/api/builds/compare', [
            'build_ids' => [$buildOne->id, $buildTwo->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('build_ids', [$buildOne->id, $buildTwo->id])
            ->assertJsonCount(2, 'builds');
    }

    public function test_compare_rejects_when_build_count_is_not_two(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $build = Build::create([
            'user_id' => $user->id,
            'name' => 'Build A',
            'status' => BuildStatus::Saved,
            'total_price' => 100,
            'total_watt' => 50,
        ]);

        $this->postJson('/api/builds/compare', [
            'build_ids' => [$build->id],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['build_ids']);

        $buildTwo = Build::create([
            'user_id' => $user->id,
            'name' => 'Build B',
            'status' => BuildStatus::Saved,
            'total_price' => 200,
            'total_watt' => 75,
        ]);
        $buildThree = Build::create([
            'user_id' => $user->id,
            'name' => 'Build C',
            'status' => BuildStatus::Saved,
            'total_price' => 300,
            'total_watt' => 90,
        ]);

        $this->postJson('/api/builds/compare', [
            'build_ids' => [$build->id, $buildTwo->id, $buildThree->id],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['build_ids']);
    }
}
