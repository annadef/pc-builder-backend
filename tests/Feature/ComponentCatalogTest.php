<?php

/**
 * Test di feature per il catalogo componenti e i seeder correlati.
 * Verifica popolamento per categoria, attributi cooling e regole di compatibilità.
 */

namespace Tests\Feature;

use App\Models\Component;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ComponentSeeder;
use Database\Seeders\CompatibilityRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComponentCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_component_seeder_populates_catalog_per_category(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(ComponentSeeder::class);

        $this->assertSame(32, Component::count());

        foreach (['cpu', 'gpu', 'ram', 'motherboard', 'storage', 'psu', 'case', 'cooling'] as $slug) {
            $this->assertSame(
                4,
                Component::whereHas('category', fn ($query) => $query->where('slug', $slug))->count(),
                "Expected 4 components for category {$slug}",
            );
        }
    }

    public function test_cooling_components_have_required_attributes(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(ComponentSeeder::class);

        $coolers = Component::whereHas('category', fn ($query) => $query->where('slug', 'cooling'))->get();

        $this->assertCount(4, $coolers);

        foreach ($coolers as $cooler) {
            $this->assertNotEmpty($cooler->attributes['socket'] ?? null);
            $this->assertContains($cooler->attributes['type'] ?? null, ['Air', 'AIO']);
        }
    }

    public function test_compatibility_rule_seeder_includes_cooling_rule(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CompatibilityRuleSeeder::class);

        $this->assertDatabaseHas('compatibility_rules', [
            'type_a' => 'cooling',
            'type_b' => 'cpu',
        ]);

        $this->assertSame(3, \App\Models\CompatibilityRule::count());
    }
}
