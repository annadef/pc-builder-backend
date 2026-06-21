<?php

/**
 * Definisce gli schemi dei campi attributo per ogni categoria componente StackPC.
 * Usato dal pannello admin e dall'API per validare e guidare l'inserimento di CPU, RAM, PSU, ecc.
 */

namespace App\Support;

use App\Models\Category;

class ComponentAttributeSchema
{
    public static function fieldsFor(string $slug): array
    {
        return match ($slug) {
            'cpu' => [
                self::text('socket', 'Socket', required: true, placeholder: 'LGA1700'),
                self::text('cores', 'Core', placeholder: '20', valueType: 'number'),
                self::text('series', 'Serie', placeholder: 'Raptor Lake'),
            ],
            'motherboard' => [
                self::text('socket', 'Socket', required: true, placeholder: 'LGA1700'),
                self::select('ram_type', 'Tipo RAM', required: true, options: ['DDR4', 'DDR5']),
                self::select('form_factor', 'Form factor', required: true, options: ['Mini-ITX', 'Micro-ATX', 'ATX', 'E-ATX']),
            ],
            'ram' => [
                self::select('type', 'Tipo', required: true, options: ['DDR4', 'DDR5']),
                self::text('speed', 'Velocità', required: true, placeholder: '5600MHz'),
                self::text('modules', 'Moduli', placeholder: '2x16GB'),
            ],
            'psu' => [
                self::text('wattage', 'Wattaggio', required: true, placeholder: '850W'),
                self::text('efficiency', 'Efficienza', placeholder: '80+ Gold'),
            ],
            'storage' => [
                self::select('type', 'Tipo', required: true, options: ['NVMe SSD', 'SATA SSD', 'HDD']),
                self::text('capacity', 'Capacità', required: true, placeholder: '1TB'),
            ],
            'case' => [
                self::select('format', 'Formato', required: true, options: ['Mini-ITX', 'Micro-ATX', 'ATX', 'E-ATX']),
                self::text('color', 'Colore', placeholder: 'Nero'),
            ],
            'gpu' => [
                self::text('memory', 'Memoria video', placeholder: '12GB'),
                self::select('type', 'Tipo memoria', options: ['GDDR6', 'GDDR6X']),
            ],
            'cooling' => [
                self::text('socket', 'Socket supportati', required: true, placeholder: 'LGA1700,AM5'),
                self::select('type', 'Tipo', required: true, options: ['Air', 'AIO']),
            ],
            default => [],
        };
    }

    public static function requiredKeysFor(string $slug): array
    {
        return array_values(array_map(
            fn (array $field) => $field['key'],
            array_filter(self::fieldsFor($slug), fn (array $field) => $field['required']),
        ));
    }

    public static function allBySlug(): array
    {
        $slugs = Category::query()
            ->orderBy('sort_order')
            ->pluck('slug')
            ->filter()
            ->all();
        $schemas = [];

        foreach ($slugs as $slug) {
            $schemas[$slug] = self::fieldsFor($slug);
        }

        return $schemas;
    }

    private static function text(
        string $key,
        string $label,
        bool $required = false,
        ?string $placeholder = null,
        string $valueType = 'string',
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'required' => $required,
            'type' => 'text',
            'value_type' => $valueType,
            'placeholder' => $placeholder,
            'options' => [],
        ];
    }

    private static function select(
        string $key,
        string $label,
        bool $required = false,
        array $options = [],
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'required' => $required,
            'type' => 'select',
            'value_type' => 'string',
            'placeholder' => null,
            'options' => $options,
        ];
    }
}
