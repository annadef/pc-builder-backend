<?php

/**
 * Gestisce il catalogo componenti StackPC: elenco, dettaglio, ricerca e filtri.
 * Fornisce anche i componenti compatibili con una build esistente; CRUD riservato agli admin.
 */

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesBuild;
use App\Models\Build;
use App\Models\Category;
use App\Models\Component;
use App\Support\ComponentAttributeSchema;
use App\Services\CompatibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ComponentController extends Controller
{
    use AuthorizesBuild;

    public function __construct(protected CompatibilityService $compatibility)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_slug' => ['sometimes', 'string', 'exists:categories,slug'],
            'brand' => ['sometimes', 'string', 'max:255'],
            'q' => ['sometimes', 'string', 'max:255'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => ['sometimes', 'numeric', 'min:0'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Component::query()->with('category');

        if (! empty($validated['category_slug'])) {
            $categoryId = Category::where('slug', $validated['category_slug'])->value('id');
            $query->where('category_id', $categoryId);
        }

        if (! empty($validated['brand'])) {
            $query->where('brand', $validated['brand']);
        }

        if (! empty($validated['q'])) {
            $q = $validated['q'];
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ilike', '%'.$q.'%')
                    ->orWhere('sku', 'ilike', '%'.$q.'%')
                    ->orWhere('brand', 'ilike', '%'.$q.'%');
            });
        }

        if (isset($validated['min_price'])) {
            $query->where('price', '>=', $validated['min_price']);
        }

        if (isset($validated['max_price'])) {
            $query->where('price', '<=', $validated['max_price']);
        }

        $perPage = $validated['per_page'] ?? 20;

        return response()->json($query->orderBy('name')->paginate($perPage));
    }

    public function show(Component $component): JsonResponse
    {
        $component->load('category');

        return response()->json($component);
    }

    public function compatible(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'build_id' => ['required', 'integer', 'exists:builds,id'],
            'category_slug' => ['required', 'string', 'exists:categories,slug'],
        ]);

        $build = Build::with(['items.component.category'])->findOrFail($validated['build_id']);

        $this->authorizeBuild($request, $build);

        $category = Category::where('slug', $validated['category_slug'])->firstOrFail();

        $existingItem = $build->items->first(fn ($item) => $item->component?->category?->id === $category->id);
        $targetQuantity = $existingItem?->quantity ?? 1;

        $selectedComponents = $build->items
            ->pluck('component')
            ->filter()
            ->reject(fn ($component) => $component->category_id === $category->id)
            ->keyBy('id');

        $baseItems = $build->items
            ->filter(fn ($item) => $item->component?->category_id !== $category->id)
            ->map(fn ($item) => [
                'component_id' => $item->component_id,
                'quantity' => $item->quantity,
            ])
            ->values()
            ->all();

        $candidates = Component::with('category')
            ->where('category_id', $category->id)
            ->get();

        $compatible = [];

        foreach ($candidates as $candidate) {
            $components = (new Collection($selectedComponents->all()))
                ->put($candidate->id, $candidate);

            $items = array_merge($baseItems, [[
                'component_id' => $candidate->id,
                'quantity' => $targetQuantity,
            ]]);

            $result = $this->compatibility->evaluateCompatibility($components, $items);

            if (empty($result['errors'])) {
                $compatible[] = array_merge($candidate->toArray(), [
                    'compatibility' => $result,
                ]);
            }
        }

        return response()->json([
            'build_id' => $build->id,
            'category' => $category,
            'results' => $compatible,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'watt' => ['nullable', 'integer', 'min:0'],
            'attributes' => ['nullable', 'array'],
            'brand' => ['nullable', 'string', 'max:255'],
        ]);

        $this->validateAttributesByCategory(
            Category::findOrFail($validated['category_id']),
            $validated['attributes'] ?? null
        );

        $component = Component::create($validated);

        return response()->json($component, 201);
    }

    public function update(Request $request, Component $component): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'watt' => ['nullable', 'integer', 'min:0'],
            'attributes' => ['nullable', 'array'],
            'brand' => ['nullable', 'string', 'max:255'],
        ]);

        $category = isset($validated['category_id'])
            ? Category::findOrFail($validated['category_id'])
            : $component->category()->firstOrFail();

        if (array_key_exists('attributes', $validated)) {
            $this->validateAttributesByCategory($category, $validated['attributes']);
        }

        $component->update($validated);

        return response()->json($component);
    }

    public function destroy(Component $component): JsonResponse
    {
        $component->delete();

        return response()->json(['message' => 'Component deleted']);
    }

    protected function validateAttributesByCategory(Category $category, ?array $attributes): void
    {
        $slug = (string) $category->slug;
        $attributes = $attributes ?? [];
        $requiredKeys = ComponentAttributeSchema::requiredKeysFor($slug);

        $missing = [];
        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $attributes) || $attributes[$key] === null || $attributes[$key] === '') {
                $missing[] = $key;
            }
        }

        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'attributes' => [
                    'Missing required attributes for category '.$slug.': '.implode(', ', $missing),
                ],
            ]);
        }
    }
}
