<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Processore', 'slug' => 'cpu', 'short_label' => 'CPU', 'sort_order' => 1, 'required_for_complete' => true, 'optional_for_complete' => false],
            ['name' => 'Scheda video', 'slug' => 'gpu', 'short_label' => 'GPU', 'sort_order' => 2, 'required_for_complete' => false, 'optional_for_complete' => true],
            ['name' => 'Memoria RAM', 'slug' => 'ram', 'short_label' => 'RAM', 'sort_order' => 3, 'required_for_complete' => true, 'optional_for_complete' => false],
            ['name' => 'Storage', 'slug' => 'storage', 'short_label' => 'SSD', 'sort_order' => 4, 'required_for_complete' => true, 'optional_for_complete' => false],
            ['name' => 'Scheda madre', 'slug' => 'motherboard', 'short_label' => 'MB', 'sort_order' => 5, 'required_for_complete' => true, 'optional_for_complete' => false],
            ['name' => 'Case', 'slug' => 'case', 'short_label' => 'CASE', 'sort_order' => 6, 'required_for_complete' => true, 'optional_for_complete' => false],
            ['name' => 'Alimentatore', 'slug' => 'psu', 'short_label' => 'PSU', 'sort_order' => 7, 'required_for_complete' => true, 'optional_for_complete' => false],
            ['name' => 'Raffreddamento', 'slug' => 'cooling', 'short_label' => 'COOL', 'sort_order' => 8, 'required_for_complete' => false, 'optional_for_complete' => true],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
