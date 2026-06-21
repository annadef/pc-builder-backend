<?php

/**
 * Controller REST per le configurazioni PC StackPC: CRUD build, anteprima e confronto.
 * Valida compatibilità, completezza e quantità componenti tramite CompatibilityService.
 */

namespace App\Http\Controllers;

use App\Enums\BuildStatus;
use App\Http\Controllers\Concerns\AuthorizesBuild;
use App\Models\Build;
use App\Models\BuildItem;
use App\Models\Component;
use App\Services\CompatibilityService;
use App\Support\BuildItemQuantity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class BuildController extends Controller
{
    use AuthorizesBuild;

    public function __construct(protected CompatibilityService $compatibility)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $builds = Build::with(['items.component.category'])
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json($builds);
    }

    public function show(Request $request, Build $build): JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $build->load(['items.component.category']);

        $itemsInput = $this->mapItemsToInput($build->items);
        $components = $build->items->pluck('component')->keyBy('id');

        $compatibility = $this->evaluateCompatibility($components, $itemsInput);
        $completeness = $this->evaluateBuildCompleteness($components, $itemsInput);

        return response()->json(array_merge($build->toArray(), [
            'compatibility' => $compatibility,
            'completeness' => $completeness,
        ]));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.component_id' => ['required', 'integer', 'exists:components,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $components = Component::with('category')
            ->whereIn('id', Arr::pluck($validated['items'], 'component_id'))
            ->get()
            ->keyBy('id');

        if ($response = $this->rejectInvalidItemQuantities($components, $validated['items'])) {
            return $response;
        }

        $compatibility = $this->evaluateCompatibility($components, $validated['items']);
        $completeness = $this->evaluateBuildCompleteness($components, $validated['items']);

        if (! empty($compatibility['errors'])) {
            return response()->json([
                'message' => 'Build non compatibile',
                'errors' => $compatibility['errors'],
                'warnings' => $compatibility['warnings'],
            ], 422);
        }

        $build = Build::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'status' => BuildStatus::fromCompleteness($completeness),
            'total_price' => 0,
            'total_watt' => 0,
        ]);

        [$totalPrice, $totalWatt] = $this->createItems($build, $validated['items'], $components);

        $build->update([
            'total_price' => $totalPrice,
            'total_watt' => $totalWatt,
        ]);

        $build->load(['items.component.category']);

        return response()->json(array_merge($build->toArray(), [
            'compatibility' => $compatibility,
            'completeness' => $completeness,
        ]), 201);
    }

    public function update(Request $request, Build $build): JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.component_id' => ['required_with:items', 'integer', 'exists:components,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
        ]);

        if (isset($validated['name'])) {
            $build->update(['name' => $validated['name']]);
        }

        $compatibility = ['errors' => [], 'warnings' => []];
        $completeness = $this->evaluateBuildCompleteness(
            $build->items->pluck('component')->keyBy('id'),
            $this->mapItemsToInput($build->items),
        );

        if (isset($validated['items'])) {
            $components = Component::with('category')
                ->whereIn('id', Arr::pluck($validated['items'], 'component_id'))
                ->get()
                ->keyBy('id');

            if ($response = $this->rejectInvalidItemQuantities($components, $validated['items'])) {
                return $response;
            }

            $compatibility = $this->evaluateCompatibility($components, $validated['items']);
            $completeness = $this->evaluateBuildCompleteness($components, $validated['items']);

            if (! empty($compatibility['errors'])) {
                return response()->json([
                    'message' => 'Build non compatibile',
                    'errors' => $compatibility['errors'],
                    'warnings' => $compatibility['warnings'],
                ], 422);
            }

            $build->items()->delete();
            [$totalPrice, $totalWatt] = $this->createItems($build, $validated['items'], $components);
            $build->update([
                'total_price' => $totalPrice,
                'total_watt' => $totalWatt,
            ]);
        }

        $build->update([
            'status' => BuildStatus::fromCompleteness($completeness),
        ]);

        $build->load(['items.component.category']);

        return response()->json(array_merge($build->toArray(), [
            'compatibility' => $compatibility,
            'completeness' => $completeness,
        ]));
    }

    public function destroy(Request $request, Build $build): JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $build->delete();

        return response()->json(['message' => 'Build deleted']);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['present', 'array'],
            'items.*.component_id' => ['required', 'integer', 'exists:components,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $items = $validated['items'];

        if ($items === []) {
            return response()->json([
                'total_price' => '0.00',
                'total_watt' => 0,
                'compatibility' => [
                    'errors' => [],
                    'warnings' => [],
                    'total_watt' => 0,
                    'psu_capacity' => null,
                ],
                'completeness' => $this->compatibility->evaluateBuildCompleteness(collect(), []),
            ]);
        }

        $components = Component::with('category')
            ->whereIn('id', Arr::pluck($items, 'component_id'))
            ->get()
            ->keyBy('id');

        if ($response = $this->rejectInvalidItemQuantities($components, $items)) {
            return $response;
        }

        $totalPrice = 0;
        $totalWatt = 0;

        foreach ($items as $itemData) {
            $component = $components->get($itemData['component_id']);

            if (! $component) {
                continue;
            }

            $totalPrice += $component->price * $itemData['quantity'];
            $totalWatt += ($component->watt ?? 0) * $itemData['quantity'];
        }

        $compatibility = $this->evaluateCompatibility($components, $items);
        $completeness = $this->evaluateBuildCompleteness($components, $items);

        return response()->json([
            'total_price' => number_format($totalPrice, 2, '.', ''),
            'total_watt' => $totalWatt,
            'compatibility' => $compatibility,
            'completeness' => $completeness,
        ]);
    }

    public function compare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'build_ids' => ['required', 'array', 'size:2'],
            'build_ids.*' => ['integer', 'distinct', 'exists:builds,id'],
        ]);

        $userId = $request->user()->id;

        $builds = Build::with(['items.component.category'])
            ->whereIn('id', $validated['build_ids'])
            ->where('user_id', $userId)
            ->get()
            ->keyBy('id');

        $missing = array_values(array_diff($validated['build_ids'], $builds->keys()->all()));
        if (! empty($missing)) {
            return response()->json([
                'message' => 'Alcune build non sono accessibili.',
                'missing_build_ids' => $missing,
            ], 403);
        }

        $summaries = $builds->map(function (Build $build) {
            $byCategory = $build->items
                ->map(fn ($item) => [
                    'category' => $item->component?->category?->slug,
                    'component_id' => $item->component_id,
                    'name' => $item->component?->name,
                    'sku' => $item->component?->sku,
                    'quantity' => $item->quantity,
                    'line_price' => (string) $item->price,
                    'unit_watt' => $item->component?->watt,
                ])
                ->filter(fn ($row) => ! empty($row['category']))
                ->groupBy('category')
                ->map(fn ($rows) => $rows->values())
                ->all();

            return [
                'id' => $build->id,
                'name' => $build->name,
                'status' => $build->status->value,
                'status_label' => $build->status_label,
                'total_price' => (string) $build->total_price,
                'total_watt' => $build->total_watt,
                'items_by_category' => $byCategory,
            ];
        })->values();

        $allCategories = $builds
            ->flatMap(fn (Build $b) => $b->items->map(fn ($i) => $i->component?->category?->slug))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return response()->json([
            'build_ids' => $validated['build_ids'],
            'categories' => $allCategories,
            'builds' => $summaries,
        ]);
    }

    protected function createItems(Build $build, array $items, Collection $components): array
    {
        $totalPrice = 0;
        $totalWatt = 0;

        foreach ($items as $itemData) {
            $component = $components->get($itemData['component_id']);

            if (! $component) {
                continue;
            }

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

        return [$totalPrice, $totalWatt];
    }

    protected function mapItemsToInput(iterable $items): array
    {
        $mapped = [];

        foreach ($items as $item) {
            $mapped[] = [
                'component_id' => $item->component_id,
                'quantity' => $item->quantity,
            ];
        }

        return $mapped;
    }

    protected function evaluateCompatibility(Collection $components, array $items): array
    {
        return $this->compatibility->evaluateCompatibility($components, $items);
    }

    protected function evaluateBuildCompleteness(Collection $components, array $items): array
    {
        return $this->compatibility->evaluateBuildCompleteness($components, $items);
    }

    protected function rejectInvalidItemQuantities(Collection $components, array $items): ?JsonResponse
    {
        $errors = BuildItemQuantity::validateItems($items, $components);

        if ($errors === []) {
            return null;
        }

        return response()->json([
            'message' => 'Quantità non valida.',
            'errors' => $errors,
        ], 422);
    }
}
