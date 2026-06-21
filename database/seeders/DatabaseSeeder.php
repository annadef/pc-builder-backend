<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\BuildSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CompatibilityRuleSeeder;
use Database\Seeders\ComponentSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
                'is_admin' => false,
            ]
        );

        $this->call([
            CategorySeeder::class,
            ComponentSeeder::class,
            CompatibilityRuleSeeder::class,
            BuildSeeder::class,
        ]);
    }
}
