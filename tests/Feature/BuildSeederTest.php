<?php

/**
 * Test di feature per il seeder delle configurazioni demo StackPC.
 * Verifica che BuildSeeder popoli build e preventivi per l'utente di test.
 */

namespace Tests\Feature;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\BuildSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ComponentSeeder;
use Database\Seeders\CompatibilityRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuildSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_build_seeder_creates_demo_builds_for_test_user(): void
    {
        $this->seed([
            CategorySeeder::class,
            ComponentSeeder::class,
            CompatibilityRuleSeeder::class,
        ]);

        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $this->seed(BuildSeeder::class);

        $builds = Build::with('items.component.category')
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        $this->assertCount(4, $builds);

        $intelGaming = $builds->firstWhere('name', '① Gaming Intel — configurazione completa');
        $this->assertNotNull($intelGaming);
        $this->assertSame(BuildStatus::Complete, $intelGaming->status);
        $this->assertSame(8, $intelGaming->items->count());
        $this->assertGreaterThan(0, (float) $intelGaming->total_price);
        $this->assertGreaterThan(0, $intelGaming->total_watt);
        $this->assertSame(1, Quote::where('build_id', $intelGaming->id)->count());

        $amdBudget = $builds->firstWhere('name', '② AMD AM4 — build economica completa');
        $this->assertNotNull($amdBudget);
        $this->assertSame(BuildStatus::Complete, $amdBudget->status);
        $this->assertSame(8, $amdBudget->items->count());

        $partialUpgrade = $builds->firstWhere('name', '③ Upgrade mirato — configurazione parziale');
        $this->assertNotNull($partialUpgrade);
        $this->assertSame(BuildStatus::Saved, $partialUpgrade->status);
        $this->assertSame(4, $partialUpgrade->items->count());

        $officeNoGpu = $builds->firstWhere('name', '④ PC ufficio — completa senza GPU');
        $this->assertNotNull($officeNoGpu);
        $this->assertSame(BuildStatus::Complete, $officeNoGpu->status);
        $this->assertSame(7, $officeNoGpu->items->count());
        $this->assertFalse(
            $officeNoGpu->items->contains(
                fn ($item) => $item->component?->category?->slug === 'gpu'
            )
        );
    }
}
