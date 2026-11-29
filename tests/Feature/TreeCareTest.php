<?php

namespace Tests\Feature;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TreeCareTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper para crear un usuario de prueba directamente sin depender de factories.
     */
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
                'harvest_reward' => 10,
            ]
        );
    }

    /** 1. Cuidado exitoso fuera de cooldown */
    public function test_care_tree_successfully(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Pino de prueba',
            'health' => 50,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
            'next_care_at' => now()->subMinutes(10),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/care");

        $response->assertOk()
            ->assertJsonPath('tree.progress', 1)
            ->assertJsonPath('tree.health', 70);

        $tree->refresh();
        $this->assertEquals(1, $tree->progress);
        $this->assertEquals(70, $tree->health);
        $this->assertNotNull($tree->last_cared_at);
        $this->assertNotNull($tree->next_care_at);
    }

    /** 2. Bloqueo por cooldown activo (409 Conflict) */
    public function test_care_tree_blocked_by_cooldown(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol cansado',
            'health' => 50,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
            'next_care_at' => now()->addMinutes(30),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/care");

        $response->assertStatus(409)
            ->assertJsonStructure(['next_care_at']);

        $tree->refresh();
        $this->assertEquals(0, $tree->progress);
    }

    /** 3. Ascenso de nivel al completar cuidados */
    public function test_care_tree_level_up(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol listo para subir',
            'health' => 80,
            'level' => 1,
            'progress' => 4,
            'status' => 'ACTIVE',
            'next_care_at' => now()->subMinutes(5),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/care");

        $response->assertOk()
            ->assertJsonPath('tree.level', 2)
            ->assertJsonPath('tree.progress', 0);

        $tree->refresh();
        $this->assertEquals(2, $tree->level);
        $this->assertEquals(0, $tree->progress);
    }

    /** 4. Transición a estado MATURE al alcanzar nivel 10 */
    public function test_care_tree_transition_to_mature(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol cerca del máximo',
            'health' => 80,
            'level' => 9,
            'progress' => 4,
            'status' => 'ACTIVE',
            'next_care_at' => now()->subMinutes(5),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/care");

        $response->assertOk()
            ->assertJsonPath('tree.level', 10)
            ->assertJsonPath('tree.status', 'MATURE');

        $tree->refresh();
        $this->assertEquals(10, $tree->level);
        $this->assertEquals('MATURE', $tree->status);
    }

    /** 5. Protección de recursos cruzados (403 Forbidden) */
    public function test_care_other_user_tree_forbidden(): void
    {
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $owner->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol ajeno',
            'health' => 100,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
            'next_care_at' => null,
        ]);

        $response = $this->actingAs($otherUser, 'sanctum')
            ->postJson("/api/trees/{$tree->id}/care");

        $response->assertForbidden();
    }

    /** 6. Bloqueo de cuidado en estado terminal (DEAD / MATURE) */
    public function test_care_tree_in_terminal_state_blocked(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $deadTree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Árbol muerto',
            'health' => 0,
            'level' => 3,
            'progress' => 0,
            'status' => 'DEAD',
            'next_care_at' => null,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/trees/{$deadTree->id}/care");

        $response->assertStatus(409);
    }
}
