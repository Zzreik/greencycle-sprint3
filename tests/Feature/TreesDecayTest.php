<?php

namespace Tests\Feature;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TreesDecayTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::create([
            'name' => 'Usuario Test',
            'email' => 'user_'.Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'role' => 'USER',
            'status' => 'ACTIVE',
            'coins' => 100,
        ]);
    }

    private function getOrCreateSeedType(): SeedType
    {
        return SeedType::firstOrCreate(
            ['name' => 'Basica'],
            [
                'description' => 'Semilla estándar',
                'cares_per_level' => 5,
                'harvest_reward' => 15,
            ]
        );
    }

    /** 1. Verificar deterioro de salud (-20) tras 24 horas sin cuidado */
    public function test_decay_command_reduces_health_after_24_hours(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Roble Joven',
            'health' => 100,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
            'last_decay_at' => now()->subHours(25),
        ]);

        $this->artisan('trees:decay')->assertSuccessful();

        $tree->refresh();
        $this->assertEquals(80, $tree->health);
        $this->assertEquals('ACTIVE', $tree->status);
    }

    /** 2. Árbol muere si la salud llega a 0 */
    public function test_decay_command_marks_tree_as_dead_when_health_reaches_zero(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Roble Débil',
            'health' => 15,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
            'last_decay_at' => now()->subHours(26),
        ]);

        $this->artisan('trees:decay')->assertSuccessful();

        $tree->refresh();
        $this->assertEquals(0, $tree->health);
        $this->assertEquals('DEAD', $tree->status);
    }

    /** 3. Expiración de efectos activos caducados */
    public function test_decay_command_expires_outdated_active_effects(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol Con Efecto',
            'health' => 100,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
        ]);

        $item = Item::create([
            'name' => 'Fertilizante Rápido',
            'description' => 'Aumenta crecimiento',
            'price' => 50,
            'effect_type' => 'ACCELERATOR',
            'duration' => 60,
            'purchasable' => true,
        ]);

        $effect = ActiveEffect::create([
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'starts_at' => now()->subHours(2),
            'expires_at' => now()->subHour(),
            'status' => 'ACTIVE',
        ]);

        $this->artisan('trees:decay')->assertSuccessful();

        $effect->refresh();
        $this->assertEquals('EXPIRED', $effect->status);
    }
}
