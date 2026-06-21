<?php

namespace Database\Seeders;

use App\Models\CompatibilityRule;
use Illuminate\Database\Seeder;

class CompatibilityRuleSeeder extends Seeder
{
    public function run(): void
    {
        CompatibilityRule::updateOrCreate(
            ['type_a' => 'cpu', 'type_b' => 'motherboard'],
            [
                'rule' => [
                    'field_a' => 'socket',
                    'field_b' => 'socket',
                    'operator' => '=',
                ],
                'message' => 'CPU e scheda madre hanno socket incompatibili.',
            ]
        );

        CompatibilityRule::updateOrCreate(
            ['type_a' => 'ram', 'type_b' => 'motherboard'],
            [
                'rule' => [
                    'field_a' => 'type',
                    'field_b' => 'ram_type',
                    'operator' => '=',
                ],
                'message' => 'RAM e scheda madre hanno tipi di memoria incompatibili.',
            ]
        );

        CompatibilityRule::updateOrCreate(
            ['type_a' => 'cooling', 'type_b' => 'cpu'],
            [
                'rule' => [
                    'field_a' => 'socket',
                    'field_b' => 'socket',
                    'operator' => 'contains',
                ],
                'message' => 'Il dissipatore non supporta lo socket della CPU.',
            ]
        );
    }
}
