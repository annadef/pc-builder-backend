<?php

/**
 * Servizio centrale di valutazione build StackPC: completezza, compatibilità e wattaggio totale.
 * Applica le CompatibilityRule confrontando gli attributi dei componenti selezionati nel configuratore.
 */

namespace App\Services;

use App\Models\Category;
use App\Models\CompatibilityRule;
use App\Models\Component;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CompatibilityService
{
    public function evaluateBuildCompleteness(Collection $components, array $items): array
    {
        $completenessCategories = Category::query()
            ->where(function ($query) {
                $query->where('required_for_complete', true)
                    ->orWhere('optional_for_complete', true);
            })
            ->orderBy('sort_order')
            ->get();

        $requiredSlugs = $completenessCategories
            ->where('required_for_complete', true)
            ->pluck('slug')
            ->all();
        $optionalSlugs = $completenessCategories
            ->where('optional_for_complete', true)
            ->pluck('slug')
            ->all();
        $categoriesBySlug = $completenessCategories->keyBy('slug');

        $presentSlugs = [];

        foreach ($items as $item) {
            $component = $components->get($item['component_id']);

            if (! $component?->category?->slug) {
                continue;
            }

            $presentSlugs[] = $component->category->slug;
        }

        $presentSlugs = array_values(array_unique($presentSlugs));
        $missingRequired = array_values(array_diff($requiredSlugs, $presentSlugs));
        $missingOptional = array_values(array_diff($optionalSlugs, $presentSlugs));

        return [
            'missing_required' => $this->formatMissingCategories($missingRequired, $categoriesBySlug),
            'missing_optional' => $this->formatMissingCategories($missingOptional, $categoriesBySlug),
            'mounted_count' => count($presentSlugs),
            'is_partial' => count($presentSlugs) > 0 && $missingRequired !== [],
            'is_complete' => $missingRequired === [],
        ];
    }

    public function evaluateCompatibility(Collection $components, array $items): array
    {
        $errors = [];
        $warnings = [];
        $totalWatt = 0;

        foreach ($items as $item) {
            $component = $components->get($item['component_id']);

            if (! $component) {
                continue;
            }

            $totalWatt += ($component->watt ?? 0) * $item['quantity'];
        }

        $grouped = $components->groupBy(fn ($component) => $component->category?->slug ?? '');
        $presentCategories = $grouped->keys()->filter()->all();

        $rules = CompatibilityRule::whereIn('type_a', $presentCategories)
            ->whereIn('type_b', $presentCategories)
            ->get();

        foreach ($rules as $rule) {
            $componentA = $grouped->get($rule->type_a)?->first();
            $componentB = $grouped->get($rule->type_b)?->first();

            if (! $componentA || ! $componentB) {
                continue;
            }

            if (! $this->matchesCompatibilityRule($componentA, $componentB, $rule)) {
                $errors[] = $rule->message ?: sprintf(
                    'Incompatibilità tra %s e %s.',
                    $rule->type_a,
                    $rule->type_b
                );
            }
        }

        $psu = $grouped->get('psu')?->first();
        $psuCapacity = $psu
            ? $this->parseWattage(Arr::get($psu->attributes, 'wattage'))
            : null;

        if ($psu) {
            if ($psuCapacity === null) {
                $warnings[] = 'PSU selezionata ma wattaggio non riconosciuto.';
            } elseif ($totalWatt > $psuCapacity) {
                $errors[] = 'PSU non fornisce abbastanza potenza per il totale dei componenti.';
            } elseif ($totalWatt > $psuCapacity * 0.8) {
                $warnings[] = 'La PSU è vicina al limite: considera un modello più potente.';
            }
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'total_watt' => $totalWatt,
            'psu_capacity' => $psuCapacity,
        ];
    }

    public function matchesCompatibilityRule(Component $componentA, Component $componentB, CompatibilityRule $rule): bool
    {
        $fieldA = Arr::get($rule->rule, 'field_a');
        $fieldB = Arr::get($rule->rule, 'field_b');
        $operator = Arr::get($rule->rule, 'operator', '=');

        $valueA = Arr::get($componentA->attributes, $fieldA);
        $valueB = Arr::get($componentB->attributes, $fieldB);

        if ($operator === '=') {
            return Str::lower((string) $valueA) === Str::lower((string) $valueB);
        }

        if ($operator === '!=') {
            return Str::lower((string) $valueA) !== Str::lower((string) $valueB);
        }

        if ($operator === 'contains') {
            return str_contains(Str::lower((string) $valueA), Str::lower((string) $valueB))
                || str_contains(Str::lower((string) $valueB), Str::lower((string) $valueA));
        }

        return true;
    }

    public function parseWattage(?string $value): ?int
    {
        if (! $value) {
            return null;
        }

        preg_match('/(\d+)/', $value, $matches);

        return isset($matches[1]) ? (int) $matches[1] : null;
    }

    private function formatMissingCategories(array $slugs, Collection $categoriesBySlug): array
    {
        return array_map(
            fn (string $slug) => [
                'slug' => $slug,
                'label' => $categoriesBySlug->get($slug)?->name
                    ?? Str::title(str_replace('-', ' ', $slug)),
            ],
            $slugs
        );
    }
}

