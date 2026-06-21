<?php

/**
 * Utility per limiti di quantità per categoria nelle build StackPC (es. fino a 4 moduli RAM).
 * Espone etichette e validazione usate da BuildController e dal modello Category.
 */

namespace App\Support;

use App\Models\Component;
use Illuminate\Support\Collection;

class BuildItemQuantity
{
    public const MAX_BY_CATEGORY_SLUG = [
        'ram' => 4,
    ];

    public const QUANTITY_LABEL_BY_CATEGORY_SLUG = [
        'ram' => 'Moduli RAM',
    ];

    public static function defaultMax(): int
    {
        return 1;
    }

    public static function maxForCategorySlug(?string $slug): int
    {
        if ($slug === null) {
            return self::defaultMax();
        }

        return self::MAX_BY_CATEGORY_SLUG[$slug] ?? self::defaultMax();
    }

    public static function quantityLabelForCategorySlug(?string $slug): ?string
    {
        if ($slug === null) {
            return null;
        }

        return self::QUANTITY_LABEL_BY_CATEGORY_SLUG[$slug] ?? null;
    }

    public static function validateItems(array $items, Collection $components): array
    {
        $errors = [];

        foreach ($items as $item) {
            $component = $components->get($item['component_id']);

            if (! $component) {
                continue;
            }

            $slug = $component->category?->slug;
            $max = self::maxForCategorySlug($slug);

            if ($item['quantity'] <= $max) {
                continue;
            }

            $label = $component->category?->name ?? $slug ?? 'componente';
            $errors[] = sprintf('Quantità massima per %s: %d.', $label, $max);
        }

        return $errors;
    }
}
