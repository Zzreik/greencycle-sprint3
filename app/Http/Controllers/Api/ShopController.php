<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ShopController extends Controller
{
    /**
     * Listar todos los ítems disponibles en la tienda (index).
     */
    public function index()
    {
        $items = Item::where('purchasable', true)->get();

        return response()->json($items, Response::HTTP_OK);
    }

    /**
     * Alias para listar ítems.
     */
    public function items()
    {
        return $this->index();
    }

    /**
     * Comprar un ítem de la tienda.
     */
    public function buy(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:items,id',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $quantity = $request->input('quantity', 1);

        return DB::transaction(function () use ($request, $quantity) {
            $user = User::where('id', $request->user()->id)->lockForUpdate()->firstOrFail();
            $item = Item::findOrFail($request->item_id);

            // Validar si el ítem está disponible para compra
            if (! $item->purchasable) {
                return response()->json([
                    'error' => 'Este item no esta disponible para la compra.',
                    'message' => 'Este item no esta disponible para la compra.',
                ], Response::HTTP_CONFLICT);
            }

            $totalCost = $item->price * $quantity;

            // Validar monedas suficientes
            if ($user->coins < $totalCost) {
                return response()->json([
                    'error' => 'Monedas insuficientes para realizar esta compra.',
                    'message' => 'Monedas insuficientes para realizar esta compra.',
                    'required_coins' => $totalCost,
                    'user_coins' => $user->coins,
                ], Response::HTTP_CONFLICT);
            }

            // Descontar monedas al usuario
            $user->coins -= $totalCost;
            $user->save();

            // Registrar la compra
            $purchase = Purchase::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'quantity' => $quantity,
                'unit_price' => $item->price,
                'total' => $totalCost,
            ]);

            // Actualizar o crear en el inventario del usuario
            $inventory = Inventory::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'item_id' => $item->id,
                ],
                [
                    'quantity' => 0,
                    'purchases_made' => 0,
                ]
            );

            $inventory->quantity += $quantity;
            $inventory->purchases_made += $quantity;
            $inventory->save();

            return response()->json([
                'message' => '¡Compra realizada con exito!',
                'user_coins' => $user->coins,
                'purchase' => $purchase,
                'inventory' => $inventory->load('item'),
            ], Response::HTTP_CREATED);
        });
    }
}
