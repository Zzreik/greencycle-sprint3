<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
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

    public function test_list_inventory_successfully(): void
    {
        $user = $this->createUser();
        $item = Item::create([
            'name' => 'Acelerador de Crecimiento',
            'description' => 'Elimina el tiempo de espera',
            'price' => 30,
            'effect_type' => 'ACCELERATOR',
            'duration' => 30,
            'purchasable' => true,
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/inventory');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.quantity', 2);
    }

    public function test_use_item_successfully(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Pino Joven',
            'health' => 50,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
            'next_care_at' => now()->addMinutes(45),
        ]);

        $item = Item::create([
            'name' => 'Super Fertilizante',
            'description' => 'Quita el cooldown',
            'price' => 40,
            'effect_type' => 'ACCELERATOR',
            'duration' => 60,
            'purchasable' => true,
        ]);

        Inventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/inventory/{$item->id}/use", [
                'tree_id' => $tree->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('inventory_quantity', 0)
            ->assertJsonPath('tree.next_care_at', null);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 0,
        ]);

        $this->assertDatabaseHas('active_effects', [
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'status' => 'ACTIVE',
        ]);
    }

    public function test_use_item_without_inventory_fails(): void
    {
        $user = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Roble',
            'health' => 80,
            'level' => 2,
            'progress' => 0,
            'status' => 'ACTIVE',
        ]);

        $item = Item::create([
            'name' => 'Pesticida',
            'description' => 'Cura el árbol',
            'price' => 25,
            'effect_type' => 'ACCELERATOR',
            'duration' => 0,
            'purchasable' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/inventory/{$item->id}/use", [
                'tree_id' => $tree->id,
            ]);

        $response->assertStatus(409);
    }

    public function test_use_item_on_other_user_tree_forbidden(): void
    {
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $seedType = $this->getOrCreateSeedType();

        $tree = Tree::create([
            'user_id' => $owner->id,
            'seed_type_id' => $seedType->id,
            'name' => 'Arbol Ajeno',
            'health' => 80,
            'level' => 1,
            'progress' => 0,
            'status' => 'ACTIVE',
        ]);

        $item = Item::create([
            'name' => 'Fertilizante',
            'description' => 'Item de prueba',
            'price' => 20,
            'effect_type' => 'ACCELERATOR',
            'duration' => 0,
            'purchasable' => true,
        ]);

        Inventory::create([
            'user_id' => $otherUser->id,
            'item_id' => $item->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($otherUser, 'sanctum')
            ->postJson("/api/inventory/{$item->id}/use", [
                'tree_id' => $tree->id,
            ]);

        $response->assertForbidden();
    }
}
