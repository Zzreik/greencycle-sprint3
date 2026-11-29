<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper para crear un usuario sin depender de UserFactory (ya que users table no tiene email_verified_at)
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

    public function test_list_shop_items_successfully(): void
    {
        Item::create([
            'name' => 'Fertilizante Rápido',
            'description' => 'Aumenta el crecimiento del árbol',
            'price' => 50,
            'effect_type' => 'ACCELERATOR',
            'duration' => 60,
            'purchasable' => true,
        ]);

        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/shop/items');

        $response->assertStatus(200);
    }

    public function test_buy_item_successfully(): void
    {
        $user = $this->createUser(100);

        $item = Item::create([
            'name' => 'Fertilizante Rápido',
            'description' => 'Aumenta el crecimiento del árbol',
            'price' => 50,
            'effect_type' => 'ACCELERATOR',
            'duration' => 60,
            'purchasable' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/shop/buy', [
                'item_id' => $item->id,
                'quantity' => 1,
            ]);

        $response->assertStatus(201);

        $user->refresh();
        $this->assertEquals(50, $user->coins);
        $this->assertDatabaseHas('purchases', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
            'total' => 50,
        ]);
    }

    public function test_buy_item_insufficient_coins(): void
    {
        $user = $this->createUser(20);

        $item = Item::create([
            'name' => 'Fertilizante Rápido',
            'description' => 'Aumenta el crecimiento del árbol',
            'price' => 50,
            'effect_type' => 'ACCELERATOR',
            'duration' => 60,
            'purchasable' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/shop/buy', [
                'item_id' => $item->id,
                'quantity' => 1,
            ]);

        $response->assertStatus(409);
    }

    public function test_buy_item_accumulates_inventory(): void
    {
        $user = $this->createUser(200);

        $item = Item::create([
            'name' => 'Fertilizante Rápido',
            'description' => 'Aumenta el crecimiento del árbol',
            'price' => 50,
            'effect_type' => 'ACCELERATOR',
            'duration' => 60,
            'purchasable' => true,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/shop/buy', [
                'item_id' => $item->id,
                'quantity' => 2,
            ]);

        $this->assertDatabaseHas('inventories', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);
    }
}
