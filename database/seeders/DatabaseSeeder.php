<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Tree;
use App\Models\SeedType;
use App\Models\Item;
use App\Models\Inventory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database for assessment and testing.
     */
    public function run(): void
    {
        // 1. Ejecutar seeders de catálogo obligatorios
        $this->call([
            SeedTypeSeeder::class,
            ItemSeeder::class,
        ]);

        $seedType = SeedType::first();
        $items = Item::all();

        // 2. Crear/Actualizar usuario demo de evaluación con saldo suficiente (1000 monedas)
        $user = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Usuario Evaluacion',
                'password' => bcrypt('password'),
                'coins' => 1000, // Permite probar compras múltiples en la tienda
            ]
        );

        // Limpiar registros previos del usuario demo usando Eloquent directo sobre las tablas
        Tree::where('user_id', $user->id)->delete();
        Inventory::where('user_id', $user->id)->delete();

        // 3. Árbol 1: Plantón recién sembrado (Nivel 1, Salud 100%, ACTIVE)
        // Permite probar: POST /api/trees/{id}/care (cuidado normal)
        Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType ? $seedType->id : 1,
            'name' => 'Roble Joven (Nivel 1)',
            'level' => 1,
            'progress' => 0,
            'health' => 100,
            'status' => 'ACTIVE',
            'last_cared_at' => null,
            'next_care_at' => null,
        ]);

        // 4. Árbol 2: Árbol debilitado (Nivel 3, Salud 40%, ACTIVE)
        // Permite probar: Recuperación de salud mediante riego o uso de ítems
        Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType ? $seedType->id : 1,
            'name' => 'Pino Necesitado de Cuidado (Salud 40%)',
            'level' => 3,
            'progress' => 2,
            'health' => 40,
            'status' => 'ACTIVE',
            'last_cared_at' => null,
            'next_care_at' => null,
        ]);

        // 5. Árbol 3: Al borde de la madurez (Nivel 9, Progreso 4/5, ACTIVE)
        // Permite probar: Transición automática de nivel 9 -> 10 y cambio de estado a MATURE con 1 solo cuidado
        Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType ? $seedType->id : 1,
            'name' => 'Cerezo a Punto de Madurar (Nivel 9)',
            'level' => 9,
            'progress' => 4,
            'health' => 100,
            'status' => 'ACTIVE',
            'last_cared_at' => null,
            'next_care_at' => null,
        ]);

        // 6. Árbol 4: Maduro listo para Cosechar (Nivel 10, Progreso 5/5, MATURE)
        // Permite probar: POST /api/trees/{id}/harvest (Cosecha exitosa -> otorga monedas y pasa a HARVESTED)
        Tree::create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType ? $seedType->id : 1,
            'name' => 'Manzano Maduro (Listo para Cosechar)',
            'level' => 10,
            'progress' => 5,
            'health' => 100,
            'status' => 'MATURE',
            'last_cared_at' => null,
            'next_care_at' => null,
        ]);

        // 7. Inventario Inicial (Poblado con ítems del catálogo)
        // Permite probar: GET /api/inventory y POST /api/inventory/use inmediatamente
        foreach ($items as $item) {
            Inventory::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'quantity' => 3,
            ]);
        }
    }
}
