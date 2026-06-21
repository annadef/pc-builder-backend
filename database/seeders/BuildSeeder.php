<?php

namespace Database\Seeders;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\BuildItem;
use App\Models\Component;
use App\Models\Quote;
use App\Models\User;
use App\Services\CompatibilityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class BuildSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'test@example.com')->first();

        if (! $user) {
            return;
        }

        $compatibility = app(CompatibilityService::class);

        $exampleBuilds = [
            [
                'name' => '① Gaming Intel — configurazione completa',
                'seed_quote' => true,
                'items' => [
                    'INTEL-I7-14700K' => 1,
                    'ASUS-ROG-Z790-E' => 1,
                    'CORSAIR-VENGEANCE-32GB' => 2,
                    'NVIDIA-RTX-4070-TI' => 1,
                    'SAMSUNG-980-PRO-1TB' => 1,
                    'SEASONIC-GX-850' => 1,
                    'CORSAIR-4000D' => 1,
                    'ARCTIC-LFII-240' => 1,
                ],
            ],
            [
                'name' => '② AMD AM4 — build economica completa',
                'items' => [
                    'AMD-R5-5600' => 1,
                    'GB-B550-AORUS' => 1,
                    'CORSAIR-DDR4-32GB' => 1,
                    'AMD-RX-7600' => 1,
                    'CRUCIAL-P3-1TB' => 1,
                    'EVGA-SN750-GT' => 1,
                    'FRACTAL-MESHIFY2-C' => 1,
                    'CM-HYPER-212' => 1,
                ],
            ],
            [
                'name' => '③ Upgrade mirato — configurazione parziale',
                'items' => [
                    'AMD-R7-7800X3D' => 1,
                    'ASUS-TUF-B650-PLUS' => 1,
                    'GSKILL-TRIDENT-32GB' => 1,
                    'SAMSUNG-980-PRO-1TB' => 1,
                ],
            ],
            [
                'name' => '④ PC ufficio — completa senza GPU',
                'items' => [
                    'INTEL-I5-14600K' => 1,
                    'MSI-B760M-MORTAR' => 1,
                    'CORSAIR-DDR4-32GB' => 1,
                    'CRUCIAL-P3-1TB' => 1,
                    'CORSAIR-RM650' => 1,
                    'NZXT-H510' => 1,
                    'BQ-PURE-ROCK-2' => 1,
                ],
            ],
        ];

        $demoNames = array_column($exampleBuilds, 'name');

        Build::where('user_id', $user->id)
            ->whereNotIn('name', $demoNames)
            ->delete();

        foreach ($exampleBuilds as $definition) {
            $this->seedBuildForUser(
                $user->id,
                $definition['name'],
                $definition['items'],
                $compatibility,
                $definition['seed_quote'] ?? false,
            );
        }
    }

    private function seedBuildForUser(
        int $userId,
        string $name,
        array $skuQuantities,
        CompatibilityService $compatibility,
        bool $seedQuote = false,
    ): void {
        $components = Component::with('category')
            ->whereIn('sku', array_keys($skuQuantities))
            ->get()
            ->keyBy('sku');

        if ($components->count() < count($skuQuantities)) {
            return;
        }

        $items = [];
        $componentsById = new Collection;

        foreach ($skuQuantities as $sku => $quantity) {
            $component = $components->get($sku);

            if (! $component) {
                return;
            }

            $componentsById->put($component->id, $component);
            $items[] = [
                'component_id' => $component->id,
                'quantity' => $quantity,
            ];
        }

        $compatibilityResult = $compatibility->evaluateCompatibility($componentsById, $items);

        if (! empty($compatibilityResult['errors'])) {
            return;
        }

        $completeness = $compatibility->evaluateBuildCompleteness($componentsById, $items);

        $build = Build::updateOrCreate(
            ['name' => $name, 'user_id' => $userId],
            [
                'status' => BuildStatus::fromCompleteness($completeness),
                'total_price' => 0,
                'total_watt' => 0,
            ]
        );

        BuildItem::where('build_id', $build->id)->delete();

        $totalPrice = 0;
        $totalWatt = 0;

        foreach ($items as $itemData) {
            $component = $componentsById->get($itemData['component_id']);
            $quantity = $itemData['quantity'];
            $itemPrice = $component->price * $quantity;
            $itemWatt = ($component->watt ?? 0) * $quantity;

            BuildItem::create([
                'build_id' => $build->id,
                'component_id' => $component->id,
                'quantity' => $quantity,
                'price' => $itemPrice,
            ]);

            $totalPrice += $itemPrice;
            $totalWatt += $itemWatt;
        }

        $build->update([
            'total_price' => $totalPrice,
            'total_watt' => $totalWatt,
        ]);

        if ($seedQuote) {
            $this->seedQuoteForBuild($build->fresh(['items.component.category']), $userId);
        }
    }

    private function seedQuoteForBuild(Build $build, int $userId): void
    {
        Quote::where('build_id', $build->id)
            ->where('user_id', $userId)
            ->delete();

        Quote::create([
            'build_id' => $build->id,
            'user_id' => $userId,
            'price' => $build->total_price,
            'snapshot' => $this->makeSnapshot($build),
        ]);
    }

    private function makeSnapshot(Build $build): array
    {
        return [
            'build' => [
                'id' => $build->id,
                'name' => $build->name,
                'status' => $build->status,
                'total_price' => (string) $build->total_price,
                'total_watt' => $build->total_watt,
            ],
            'items' => $build->items->map(function ($item) {
                $component = $item->component;

                return [
                    'category_slug' => $component?->category?->slug,
                    'component_id' => $component?->id,
                    'name' => $component?->name,
                    'sku' => $component?->sku,
                    'brand' => $component?->brand,
                    'quantity' => $item->quantity,
                    'unit_price' => (string) ($component?->price ?? 0),
                    'line_price' => (string) $item->price,
                    'unit_watt' => $component?->watt,
                    'attributes' => $component?->attributes,
                ];
            })->values()->all(),
        ];
    }
}
