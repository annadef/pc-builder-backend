<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Component;
use Illuminate\Database\Seeder;

class ComponentSeeder extends Seeder
{
    public function run(): void
    {
        $components = [
            [
                'category' => 'cpu',
                'name' => 'Intel Core i7-14700K',
                'sku' => 'INTEL-I7-14700K',
                'price' => 499.99,
                'watt' => 190,
                'brand' => 'Intel',
                'attributes' => ['socket' => 'LGA1700', 'cores' => 20, 'series' => 'Raptor Lake'],
            ],
            [
                'category' => 'cpu',
                'name' => 'Intel Core i5-14600K',
                'sku' => 'INTEL-I5-14600K',
                'price' => 329.99,
                'watt' => 150,
                'brand' => 'Intel',
                'attributes' => ['socket' => 'LGA1700', 'cores' => 14, 'series' => 'Raptor Lake'],
            ],
            [
                'category' => 'cpu',
                'name' => 'AMD Ryzen 7 7800X3D',
                'sku' => 'AMD-R7-7800X3D',
                'price' => 449.99,
                'watt' => 140,
                'brand' => 'AMD',
                'attributes' => ['socket' => 'AM5', 'cores' => 8, 'series' => 'Zen 4'],
            ],
            [
                'category' => 'cpu',
                'name' => 'AMD Ryzen 5 5600',
                'sku' => 'AMD-R5-5600',
                'price' => 129.99,
                'watt' => 65,
                'brand' => 'AMD',
                'attributes' => ['socket' => 'AM4', 'cores' => 6, 'series' => 'Zen 3'],
            ],

            [
                'category' => 'gpu',
                'name' => 'NVIDIA GeForce RTX 4070 Ti',
                'sku' => 'NVIDIA-RTX-4070-TI',
                'price' => 799.99,
                'watt' => 385,
                'brand' => 'NVIDIA',
                'attributes' => ['memory' => '12GB', 'type' => 'GDDR6X'],
            ],
            [
                'category' => 'gpu',
                'name' => 'AMD Radeon RX 7800 XT',
                'sku' => 'AMD-RX-7800-XT',
                'price' => 549.99,
                'watt' => 295,
                'brand' => 'AMD',
                'attributes' => ['memory' => '16GB', 'type' => 'GDDR6'],
            ],
            [
                'category' => 'gpu',
                'name' => 'NVIDIA GeForce RTX 4060',
                'sku' => 'NVIDIA-RTX-4060',
                'price' => 329.99,
                'watt' => 130,
                'brand' => 'NVIDIA',
                'attributes' => ['memory' => '8GB', 'type' => 'GDDR6'],
            ],
            [
                'category' => 'gpu',
                'name' => 'AMD Radeon RX 7600',
                'sku' => 'AMD-RX-7600',
                'price' => 269.99,
                'watt' => 175,
                'brand' => 'AMD',
                'attributes' => ['memory' => '8GB', 'type' => 'GDDR6'],
            ],

            [
                'category' => 'ram',
                'name' => 'Corsair Vengeance DDR5 32GB',
                'sku' => 'CORSAIR-VENGEANCE-32GB',
                'price' => 189.90,
                'watt' => 10,
                'brand' => 'Corsair',
                'attributes' => ['type' => 'DDR5', 'speed' => '5600MHz', 'modules' => '2x16GB'],
            ],
            [
                'category' => 'ram',
                'name' => 'Kingston Fury DDR5 16GB',
                'sku' => 'KINGSTON-FURY-16GB',
                'price' => 79.99,
                'watt' => 8,
                'brand' => 'Kingston',
                'attributes' => ['type' => 'DDR5', 'speed' => '5200MHz', 'modules' => '2x8GB'],
            ],
            [
                'category' => 'ram',
                'name' => 'Corsair Vengeance DDR4 32GB',
                'sku' => 'CORSAIR-DDR4-32GB',
                'price' => 99.99,
                'watt' => 8,
                'brand' => 'Corsair',
                'attributes' => ['type' => 'DDR4', 'speed' => '3200MHz', 'modules' => '2x16GB'],
            ],
            [
                'category' => 'ram',
                'name' => 'G.Skill Trident Z DDR5 32GB',
                'sku' => 'GSKILL-TRIDENT-32GB',
                'price' => 159.99,
                'watt' => 10,
                'brand' => 'G.Skill',
                'attributes' => ['type' => 'DDR5', 'speed' => '6000MHz', 'modules' => '2x16GB'],
            ],

            [
                'category' => 'motherboard',
                'name' => 'ASUS ROG Strix Z790-E',
                'sku' => 'ASUS-ROG-Z790-E',
                'price' => 429.99,
                'watt' => 20,
                'brand' => 'ASUS',
                'attributes' => ['socket' => 'LGA1700', 'ram_type' => 'DDR5', 'form_factor' => 'ATX'],
            ],
            [
                'category' => 'motherboard',
                'name' => 'MSI MAG B760M Mortar',
                'sku' => 'MSI-B760M-MORTAR',
                'price' => 189.99,
                'watt' => 15,
                'brand' => 'MSI',
                'attributes' => ['socket' => 'LGA1700', 'ram_type' => 'DDR4', 'form_factor' => 'Micro-ATX'],
            ],
            [
                'category' => 'motherboard',
                'name' => 'ASUS TUF B650-PLUS',
                'sku' => 'ASUS-TUF-B650-PLUS',
                'price' => 219.99,
                'watt' => 18,
                'brand' => 'ASUS',
                'attributes' => ['socket' => 'AM5', 'ram_type' => 'DDR5', 'form_factor' => 'ATX'],
            ],
            [
                'category' => 'motherboard',
                'name' => 'Gigabyte B550 Aorus',
                'sku' => 'GB-B550-AORUS',
                'price' => 149.99,
                'watt' => 15,
                'brand' => 'Gigabyte',
                'attributes' => ['socket' => 'AM4', 'ram_type' => 'DDR4', 'form_factor' => 'ATX'],
            ],

            [
                'category' => 'storage',
                'name' => 'Samsung 980 Pro 1TB',
                'sku' => 'SAMSUNG-980-PRO-1TB',
                'price' => 129.99,
                'watt' => 5,
                'brand' => 'Samsung',
                'attributes' => ['type' => 'NVMe SSD', 'capacity' => '1TB'],
            ],
            [
                'category' => 'storage',
                'name' => 'WD Black SN850X 2TB',
                'sku' => 'WD-SN850X-2TB',
                'price' => 199.99,
                'watt' => 6,
                'brand' => 'Western Digital',
                'attributes' => ['type' => 'NVMe SSD', 'capacity' => '2TB'],
            ],
            [
                'category' => 'storage',
                'name' => 'Crucial P3 1TB',
                'sku' => 'CRUCIAL-P3-1TB',
                'price' => 69.99,
                'watt' => 4,
                'brand' => 'Crucial',
                'attributes' => ['type' => 'NVMe SSD', 'capacity' => '1TB'],
            ],
            [
                'category' => 'storage',
                'name' => 'Seagate BarraCuda 2TB',
                'sku' => 'SEAGATE-BC-2TB',
                'price' => 59.99,
                'watt' => 8,
                'brand' => 'Seagate',
                'attributes' => ['type' => 'HDD', 'capacity' => '2TB'],
            ],

            [
                'category' => 'psu',
                'name' => 'Seasonic Focus GX-850',
                'sku' => 'SEASONIC-GX-850',
                'price' => 159.99,
                'watt' => 0,
                'brand' => 'Seasonic',
                'attributes' => ['wattage' => '850W', 'efficiency' => '80+ Gold'],
            ],
            [
                'category' => 'psu',
                'name' => 'Corsair RM650',
                'sku' => 'CORSAIR-RM650',
                'price' => 99.99,
                'watt' => 0,
                'brand' => 'Corsair',
                'attributes' => ['wattage' => '650W', 'efficiency' => '80+ Gold'],
            ],
            [
                'category' => 'psu',
                'name' => 'be quiet! Straight Power 11 1000W',
                'sku' => 'BQ-SP11-1000W',
                'price' => 219.99,
                'watt' => 0,
                'brand' => 'be quiet!',
                'attributes' => ['wattage' => '1000W', 'efficiency' => '80+ Gold'],
            ],
            [
                'category' => 'psu',
                'name' => 'EVGA SuperNOVA 750 GT',
                'sku' => 'EVGA-SN750-GT',
                'price' => 119.99,
                'watt' => 0,
                'brand' => 'EVGA',
                'attributes' => ['wattage' => '750W', 'efficiency' => '80+ Gold'],
            ],

            [
                'category' => 'case',
                'name' => 'NZXT H510',
                'sku' => 'NZXT-H510',
                'price' => 79.99,
                'watt' => 0,
                'brand' => 'NZXT',
                'attributes' => ['format' => 'ATX', 'color' => 'White'],
            ],
            [
                'category' => 'case',
                'name' => 'Fractal Meshify 2 Compact',
                'sku' => 'FRACTAL-MESHIFY2-C',
                'price' => 109.99,
                'watt' => 0,
                'brand' => 'Fractal',
                'attributes' => ['format' => 'Micro-ATX', 'color' => 'Black'],
            ],
            [
                'category' => 'case',
                'name' => 'Lian Li O11 Dynamic',
                'sku' => 'LIANLI-O11-DYNAMIC',
                'price' => 149.99,
                'watt' => 0,
                'brand' => 'Lian Li',
                'attributes' => ['format' => 'ATX', 'color' => 'Black'],
            ],
            [
                'category' => 'case',
                'name' => 'Corsair 4000D Airflow',
                'sku' => 'CORSAIR-4000D',
                'price' => 94.99,
                'watt' => 0,
                'brand' => 'Corsair',
                'attributes' => ['format' => 'ATX', 'color' => 'Black'],
            ],

            [
                'category' => 'cooling',
                'name' => 'Noctua NH-D15',
                'sku' => 'NOCTUA-NH-D15',
                'price' => 109.99,
                'watt' => 5,
                'brand' => 'Noctua',
                'attributes' => ['socket' => 'LGA1700,AM4,AM5', 'type' => 'Air'],
            ],
            [
                'category' => 'cooling',
                'name' => 'Arctic Liquid Freezer II 240',
                'sku' => 'ARCTIC-LFII-240',
                'price' => 89.99,
                'watt' => 10,
                'brand' => 'Arctic',
                'attributes' => ['socket' => 'LGA1700,AM5', 'type' => 'AIO'],
            ],
            [
                'category' => 'cooling',
                'name' => 'be quiet! Pure Rock 2',
                'sku' => 'BQ-PURE-ROCK-2',
                'price' => 39.99,
                'watt' => 3,
                'brand' => 'be quiet!',
                'attributes' => ['socket' => 'LGA1700', 'type' => 'Air'],
            ],
            [
                'category' => 'cooling',
                'name' => 'Cooler Master Hyper 212',
                'sku' => 'CM-HYPER-212',
                'price' => 34.99,
                'watt' => 3,
                'brand' => 'Cooler Master',
                'attributes' => ['socket' => 'AM4', 'type' => 'Air'],
            ],
        ];

        foreach ($components as $item) {
            $category = Category::where('slug', $item['category'])->first();

            if (! $category) {
                continue;
            }

            Component::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $category->id,
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'watt' => $item['watt'],
                    'attributes' => $item['attributes'],
                    'brand' => $item['brand'],
                ]
            );
        }
    }
}
