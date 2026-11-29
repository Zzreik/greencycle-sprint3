<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActiveEffect;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class InventoryController extends Controller
{
    /**
     * GET /api/inventory
     * Listar el inventario del usuario autenticado.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $inventory = Inventory::with('item')
            ->where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->get();

        return response()->json([
            'data' => $inventory->map(function ($inv) {
                return [
                    'id' => $inv->id,
                    'item_id' => $inv->item_id,
                    'quantity' => $inv->quantity,
                    'item' => [
                        'id' => $inv->item->id,
                        'name' => $inv->item->name,
                        'description' => $inv->item->description,
                        'price' => $inv->item->price,
                        'effect_type' => $inv->item->effect_type,
                        'duration' => $inv->item->duration,
                    ],
                ];
            }),
        ], Response::HTTP_OK);
    }

    /**
     * POST /api/inventory/{item}/use
     * Usar un ítem del inventario sobre un árbol.
     */
    public function useItem(Request $request, Item $item)
    {
        $request->validate([
            'tree_id' => 'required|exists:trees,id',
        ]);

        return DB::transaction(function () use ($request, $item) {
            $user = $request->user();

            // 1. Obtener el registro de inventario con bloqueo
            $inventory = Inventory::where('user_id', $user->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $inventory || $inventory->quantity < 1) {
                return response()->json([
                    'error' => 'No tienes este ítem en tu inventario o tu cantidad es 0.',
                    'message' => 'No tienes este ítem en tu inventario o tu cantidad es 0.',
                ], Response::HTTP_CONFLICT);
            }

            // 2. Obtener el árbol y verificar propiedad y estado
            $tree = Tree::where('id', $request->input('tree_id'))
                ->lockForUpdate()
                ->firstOrFail();

            if ($tree->user_id !== $user->id) {
                return response()->json([
                    'message' => 'Este árbol no te pertenece.',
                ], Response::HTTP_FORBIDDEN);
            }

            if (strtoupper($tree->status) !== 'ACTIVE') {
                return response()->json([
                    'error' => 'Solo puedes usar ítems en árboles activos (ACTIVE).',
                    'message' => 'Solo puedes usar ítems en árboles activos (ACTIVE).',
                ], Response::HTTP_CONFLICT);
            }

            // 3. Descontar 1 del inventario
            $inventory->quantity -= 1;
            $inventory->save();

            // 4. Aplicar el efecto según el tipo de ítem
            $effectApplied = 'Efecto aplicado correctamente.';

            if ($item->duration && $item->duration > 0) {
                ActiveEffect::create([
                    'tree_id' => $tree->id,
                    'item_id' => $item->id,
                    'starts_at' => now(),
                    'expires_at' => now()->addMinutes($item->duration),
                    'status' => 'ACTIVE',
                ]);
            }

            if (strtoupper($item->effect_type) === 'ACCELERATOR') {
                $tree->next_care_at = null; // Quitar enfriamiento
                $tree->health = min(100, $tree->health + 10);
                $tree->save();
                $effectApplied = 'Enfriamiento removido y salud incrementada.';
            } else {
                $tree->health = min(100, $tree->health + 20);
                $tree->save();
            }

            return response()->json([
                'message' => $effectApplied,
                'inventory_quantity' => $inventory->quantity,
                'tree' => [
                    'id' => $tree->id,
                    'name' => $tree->name,
                    'health' => $tree->health,
                    'level' => $tree->level,
                    'status' => $tree->status,
                    'next_care_at' => $tree->next_care_at ? $tree->next_care_at->toISOString() : null,
                ],
            ], Response::HTTP_OK);
        });
    }
}
