<?php

namespace Tests\Feature;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TreeHarvestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper para crear un usuario de prueba con monedas iniciales.
     */
    private function createUser(int $coins = 100): User
    {
        return User::create([
            'name' => 'Usuario Test',
            'email' => 'user_'.Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'role' => 'USER',
            'status' => 'ACTIVE',
            'coins' => $coins,
        ]);
    }

    /**
     * Helper para obtener o crear el tipo de semilla básico.
     */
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

    /** 1. Cosecha exitosa de un árbol maduro (MATURE) */
    public function test_harvest_mature_tree_successfully(): void
    {
        $user = $this->createUser(100);
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Pino Adulto',
            'health' => 100,
            'level' => 10,
            'progress' => 0,
            'status' => 'MATURE',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertOk()
            ->assertJsonPath('coins_gained', 15)
            ->assertJsonPath('user_coins', 115)
            ->assertJsonPath('tree.status', 'HARVESTED');

        $tree->refresh();
        $user->refresh();

        $this->assertEquals('HARVESTED', $tree->status);
        $this->assertEquals(115, $user->coins);
    }

    /** 2. Intento de cosechar un árbol activo (ACTIVE) es bloqueado (409 Conflict) */
    public function test_harvest_active_tree_blocked_by_conflict(): void
    {
        $user = $this->createUser(100);
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol Joven',
            'health' => 80,
            'level' => 5,
            'progress' => 2,
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(409);

        $tree->refresh();
        $user->refresh();

        $this->assertEquals('ACTIVE', $tree->status);
        $this->assertEquals(100, $user->coins);
    }

    /** 3. Intento de cosechar un árbol muerto (DEAD) es bloqueado (409 Conflict) */
    public function test_harvest_dead_tree_blocked_by_conflict(): void
    {
        $user = $this->createUser(100);
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol Seco',
            'health' => 0,
            'level' => 4,
            'progress' => 0,
            'status' => 'DEAD',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(409);
    }

    /** 4. Intento de cosechar un árbol ya cosechado (HARVESTED) es bloqueado (409 Conflict) */
    public function test_harvest_already_harvested_tree_blocked_by_conflict(): void
    {
        $user = $this->createUser(100);
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol Cosechado Previamente',
            'health' => 100,
            'level' => 10,
            'progress' => 0,
            'status' => 'HARVESTED',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(409);
    }

    /** 5. Cosechar árbol de otro usuario está prohibido (403 Forbidden) */
    public function test_harvest_other_user_tree_forbidden(): void
    {
        $owner = $this->createUser(100);
        $otherUser = $this->createUser(50);
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $owner->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol Ajeno Maduración',
            'health' => 100,
            'level' => 10,
            'progress' => 0,
            'status' => 'MATURE',
        ]);

        $response = $this->actingAs($otherUser, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertForbidden();
    }
}
