<?php

/**
 * Test di feature per CompatibilityService: regole socket, RAM, cooling e wattaggio.
 * Usa seed catalogo e regole per validare build compatibili e incompatibili.
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Component;
use App\Models\CompatibilityRule;
use App\Services\CompatibilityService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ComponentSeeder;
use Database\Seeders\CompatibilityRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CompatibilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private CompatibilityService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(CompatibilityService::class);
    }

    public function test_seeded_intel_build_passes_socket_ram_and_cooling_rules(): void
    {
        $this->seed([
            CategorySeeder::class,
            ComponentSeeder::class,
            CompatibilityRuleSeeder::class,
        ]);

        $components = Component::with('category')
            ->whereIn('sku', [
                'INTEL-I7-14700K',
                'ASUS-ROG-Z790-E',
                'CORSAIR-VENGEANCE-32GB',
                'NOCTUA-NH-D15',
                'SEASONIC-GX-850',
            ])
            ->get()
            ->keyBy('id');

        $items = $components->map(fn (Component $component) => [
            'component_id' => $component->id,
            'quantity' => 1,
        ])->values()->all();

        $result = $this->service->evaluateCompatibility($components, $items);

        $this->assertSame([], $result['errors']);
    }

    public function test_mismatched_cpu_and_motherboard_socket_fails(): void
    {
        $cpuCategory = Category::create(['name' => 'CPU', 'slug' => 'cpu']);
        $motherboardCategory = Category::create(['name' => 'Motherboard', 'slug' => 'motherboard']);

        $cpu = Component::create([
            'category_id' => $cpuCategory->id,
            'name' => 'AMD CPU',
            'sku' => 'CPU-AM5',
            'price' => 300,
            'watt' => 100,
            'attributes' => ['socket' => 'AM5'],
        ]);
        $motherboard = Component::create([
            'category_id' => $motherboardCategory->id,
            'name' => 'Intel MB',
            'sku' => 'MB-LGA1700',
            'price' => 200,
            'watt' => 15,
            'attributes' => ['socket' => 'LGA1700', 'ram_type' => 'DDR5', 'form_factor' => 'ATX'],
        ]);

        CompatibilityRule::create([
            'type_a' => 'cpu',
            'type_b' => 'motherboard',
            'rule' => ['field_a' => 'socket', 'field_b' => 'socket', 'operator' => '='],
            'message' => 'Socket incompatibile.',
        ]);

        $components = new Collection([$cpu->id => $cpu, $motherboard->id => $motherboard]);
        $items = [
            ['component_id' => $cpu->id, 'quantity' => 1],
            ['component_id' => $motherboard->id, 'quantity' => 1],
        ];

        $result = $this->service->evaluateCompatibility($components, $items);

        $this->assertContains('Socket incompatibile.', $result['errors']);
    }

    public function test_cooler_without_cpu_socket_support_fails(): void
    {
        $cpuCategory = Category::create(['name' => 'CPU', 'slug' => 'cpu']);
        $coolingCategory = Category::create(['name' => 'Cooling', 'slug' => 'cooling']);

        $cpu = Component::create([
            'category_id' => $cpuCategory->id,
            'name' => 'Intel CPU',
            'sku' => 'CPU-LGA1700',
            'price' => 300,
            'watt' => 125,
            'attributes' => ['socket' => 'LGA1700'],
        ]);
        $cooler = Component::create([
            'category_id' => $coolingCategory->id,
            'name' => 'AM4 Cooler',
            'sku' => 'COOL-AM4',
            'price' => 40,
            'watt' => 3,
            'attributes' => ['socket' => 'AM4', 'type' => 'Air'],
        ]);

        CompatibilityRule::create([
            'type_a' => 'cooling',
            'type_b' => 'cpu',
            'rule' => ['field_a' => 'socket', 'field_b' => 'socket', 'operator' => 'contains'],
            'message' => 'Dissipatore incompatibile.',
        ]);

        $components = new Collection([$cpu->id => $cpu, $cooler->id => $cooler]);
        $items = [
            ['component_id' => $cpu->id, 'quantity' => 1],
            ['component_id' => $cooler->id, 'quantity' => 1],
        ];

        $result = $this->service->evaluateCompatibility($components, $items);

        $this->assertContains('Dissipatore incompatibile.', $result['errors']);
    }

    public function test_multi_socket_cooler_matches_intel_cpu(): void
    {
        $this->assertTrue(
            $this->service->matchesCompatibilityRule(
                new Component([
                    'attributes' => ['socket' => 'LGA1700,AM5', 'type' => 'Air'],
                ]),
                new Component([
                    'attributes' => ['socket' => 'LGA1700'],
                ]),
                new CompatibilityRule([
                    'rule' => ['field_a' => 'socket', 'field_b' => 'socket', 'operator' => 'contains'],
                ]),
            ),
        );
    }

    public function test_seeded_high_end_intel_build_triggers_psu_error_on_rm650(): void
    {
        $this->seed([
            CategorySeeder::class,
            ComponentSeeder::class,
            CompatibilityRuleSeeder::class,
        ]);

        $skus = [
            'INTEL-I7-14700K',
            'NVIDIA-RTX-4070-TI',
            'ASUS-ROG-Z790-E',
            'CORSAIR-VENGEANCE-32GB',
            'SEAGATE-BC-2TB',
            'ARCTIC-LFII-240',
            'CORSAIR-RM650',
        ];

        $components = Component::with('category')->whereIn('sku', $skus)->get()->keyBy('id');
        $ram = $components->first(fn (Component $component) => $component->sku === 'CORSAIR-VENGEANCE-32GB');

        $items = $components
            ->reject(fn (Component $component) => $component->sku === 'CORSAIR-VENGEANCE-32GB')
            ->map(fn (Component $component) => [
                'component_id' => $component->id,
                'quantity' => 1,
            ])
            ->values()
            ->push([
                'component_id' => $ram->id,
                'quantity' => 4,
            ])
            ->all();

        $result = $this->service->evaluateCompatibility($components, $items);

        $this->assertContains(
            'PSU non fornisce abbastanza potenza per il totale dei componenti.',
            $result['errors'],
        );
        $this->assertSame(653, $result['total_watt']);
        $this->assertSame(650, $result['psu_capacity']);
    }

    public function test_seeded_mid_range_build_triggers_psu_warning_on_rm650(): void
    {
        $this->seed([
            CategorySeeder::class,
            ComponentSeeder::class,
        ]);

        $components = Component::with('category')
            ->whereIn('sku', [
                'INTEL-I7-14700K',
                'AMD-RX-7800-XT',
                'ASUS-ROG-Z790-E',
                'CORSAIR-VENGEANCE-32GB',
                'SAMSUNG-980-PRO-1TB',
                'NOCTUA-NH-D15',
                'CORSAIR-RM650',
            ])
            ->get()
            ->keyBy('id');

        $items = $components->map(fn (Component $component) => [
            'component_id' => $component->id,
            'quantity' => 1,
        ])->values()->all();

        $result = $this->service->evaluateCompatibility($components, $items);

        $this->assertSame([], $result['errors']);
        $this->assertContains(
            'La PSU è vicina al limite: considera un modello più potente.',
            $result['warnings'],
        );
        $this->assertSame(525, $result['total_watt']);
    }
}
