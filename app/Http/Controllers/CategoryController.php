<?php

/**
 * Espone categorie hardware e schemi attributi usati dal configuratore StackPC.
 * Le operazioni di creazione, modifica e cancellazione sono riservate agli admin.
 */

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\ComponentAttributeSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Category::query()
                ->withCount('components')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
        );
    }

    public function attributeSchemas(): JsonResponse
    {
        return response()->json([
            'schemas' => ComponentAttributeSchema::allBySlug(),
        ]);
    }

    public function attributeSchema(Category $category): JsonResponse
    {
        return response()->json([
            'category_id' => $category->id,
            'slug' => $category->slug,
            'fields' => ComponentAttributeSchema::fieldsFor((string) $category->slug),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:categories,slug'],
            'short_label' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $category = Category::create($validated);

        return response()->json($category, 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json($category);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:categories,slug,'.$category->id],
            'short_label' => ['nullable', 'string', 'max:32'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $category->update($validated);

        return response()->json($category);
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->components()->exists()) {
            return response()->json([
                'message' => 'Impossibile eliminare una categoria con componenti associati.',
            ], 409);
        }

        $category->delete();

        return response()->json([
            'message' => 'Category deleted',
        ]);
    }
}
