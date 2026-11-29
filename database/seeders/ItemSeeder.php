<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Item::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Acelerador de Riego',
                'description' => 'Reduce el enfriamiento a 30 minutos durante 2 horas y restaura +10% de salud.',
                'price' => 5,
                'effect_type' => 'ACCELERATOR',
                'duration' => 120,
                'purchasable' => true,
            ]
        );

        Item::firstOrCreate(
            ['id' => 2],
            [
                'name' => 'Riego Automático',
                'description' => 'Mantiene la salud al máximo y aplica cuidados automáticos durante 6 horas.',
                'price' => 8,
                'effect_type' => 'AUTO_WATER',
                'duration' => 360,
                'purchasable' => true,
            ]
        );

        Item::firstOrCreate(
            ['id' => 3],
            [
                'name' => 'Semilla Especial',
                'description' => 'Permite plantar un árbol especial que sube de nivel con solo 3 cuidados y otorga 7 monedas.',
                'price' => 15,
                'effect_type' => 'SEED',
                'duration' => null,
                'purchasable' => true,
            ]
        );
    }
}
