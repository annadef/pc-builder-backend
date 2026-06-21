<?php

/**
 * Test di feature per le API e la gestione admin delle categorie componenti.
 * Copre elenco pubblico ordinato, regole quantità e CRUD riservato agli admin.
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Component;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_index_is_public_and_ordered_by_sort_order(): void
    {
        Category::create(['name' => 'Storage', 'slug' => 'storage', 'short_label' => 'SSD', 'sort_order' => 5]);
        Category::create(['name' => 'Processore', 'slug' => 'cpu', 'short_label' => 'CPU', 'sort_order' => 1]);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.slug', 'cpu')
            ->assertJsonPath('0.short_label', 'CPU')
            ->assertJsonPath('0.max_quantity', 1)
            ->assertJsonPath('0.quantity_label', null)
            ->assertJsonPath('0.components_count', 0)
            ->assertJsonPath('1.slug', 'storage');
    }

    public function test_categories_expose_quantity_rules_from_backend_config(): void
    {
        Category::create(['name' => 'RAM', 'slug' => 'ram', 'short_label' => 'RAM', 'sort_order' => 3]);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonPath('0.max_quantity', 4)
            ->assertJsonPath('0.quantity_label', 'Moduli RAM');
    }

    public function test_category_seeder_populates_display_order(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->getJson('/api/categories');

        $response->assertOk()->assertJsonCount(8);

        $this->assertSame(
            ['cpu', 'gpu', 'ram', 'storage', 'motherboard', 'case', 'psu', 'cooling'],
            collect($response->json())->pluck('slug')->all(),
        );
    }

    public function test_category_seeder_populates_completeness_flags(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonPath('0.slug', 'cpu')
            ->assertJsonPath('0.required_for_complete', true)
            ->assertJsonPath('0.optional_for_complete', false)
            ->assertJsonPath('1.slug', 'gpu')
            ->assertJsonPath('1.required_for_complete', false)
            ->assertJsonPath('1.optional_for_complete', true);
    }

    public function test_attribute_schemas_endpoint_is_public(): void
    {
        $this->seed(CategorySeeder::class);

        $response = $this->getJson('/api/categories/attribute-schemas');

        $response->assertOk()
            ->assertJsonStructure([
                'schemas' => [
                    'cpu' => [
                        ['key', 'label', 'required', 'type', 'value_type', 'placeholder', 'options'],
                    ],
                ],
            ])
            ->assertJsonPath('schemas.cpu.0.key', 'socket')
            ->assertJsonPath('schemas.cpu.0.required', true)
            ->assertJsonPath('schemas.cpu.0.value_type', 'string')
            ->assertJsonPath('schemas.cpu.1.key', 'cores')
            ->assertJsonPath('schemas.cpu.1.value_type', 'number')
            ->assertJsonPath('schemas.cooling.0.key', 'socket')
            ->assertJsonPath('schemas.cooling.0.required', true)
            ->assertJsonPath('schemas.cooling.1.key', 'type');
    }

    public function test_attribute_schema_for_category_is_public(): void
    {
        $category = Category::create([
            'name' => 'Processore',
            'slug' => 'cpu',
            'short_label' => 'CPU',
            'sort_order' => 1,
        ]);

        $response = $this->getJson('/api/categories/'.$category->id.'/attribute-schema');

        $response->assertOk()
            ->assertJsonPath('slug', 'cpu')
            ->assertJsonPath('fields.0.key', 'socket');
    }

    public function test_admin_can_delete_empty_category(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin, ['*']);

        $category = Category::create([
            'name' => 'Test',
            'slug' => 'test-empty',
            'sort_order' => 99,
        ]);

        $response = $this->deleteJson('/api/categories/'.$category->id);

        $response->assertOk()
            ->assertJsonPath('message', 'Category deleted');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_cannot_delete_category_with_components(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Sanctum::actingAs($admin, ['*']);

        $category = Category::create([
            'name' => 'Processore',
            'slug' => 'cpu',
            'sort_order' => 1,
        ]);

        Component::create([
            'category_id' => $category->id,
            'name' => 'Test CPU',
            'price' => 100,
        ]);

        $response = $this->deleteJson('/api/categories/'.$category->id);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'Impossibile eliminare una categoria con componenti associati.');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
