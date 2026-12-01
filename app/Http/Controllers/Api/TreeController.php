<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTreeRequest;
use App\Http\Resources\TreeResource;
use App\Models\Tree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TreeController extends Controller
{
    public function index(Request $request)
    {
        $trees = $request->user()->trees()->latest()->get();

        return TreeResource::collection($trees);
    }

    public function store(StoreTreeRequest $request)
    {
        $datos = $request->validated();

        $tree = $request->user()->trees()->create([
            'seed_type_id' => $datos['seed_type_id'],
            'name' => $datos['name'] ?? null,
            'level' => 0,
            'health' => 100,
            'progress' => 0,
            'status' => 'ACTIVE',
            'last_decay_at' => now(),
        ]);

        return (new TreeResource($tree))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, Tree $tree)
    {
        abort_unless($tree->user_id === $request->user()->id, Response::HTTP_FORBIDDEN, 'Este arbol no te pertenece.');

        return new TreeResource($tree);
    }

    public function care(Request $request, Tree $tree)
    {
        return DB::transaction(function () use ($request, $tree) {
            // Bloqueo de concurrencia a nivel de BD para peticiones simultáneas
            $tree = Tree::where('id', $tree->id)->lockForUpdate()->firstOrFail();

            // 1. Autorización: Verificar propiedad del recurso
            if ($tree->user_id !== $request->user()->id) {
                return response()->json([
                    'message' => 'Este arbol no te pertenece.',
                ], Response::HTTP_FORBIDDEN);
            }

            // 2. Validación de Estado Terminal (DEAD o MATURE)
            $status = strtoupper($tree->status);
            if (in_array($status, ['DEAD', 'MATURE'])) {
                return response()->json([
                    'error' => "El arbol no puede recibir mas cuidados porque su estado es {$status}.",
                    'message' => "El arbol no puede recibir mas cuidados porque su estado es {$status}.",
                ], Response::HTTP_CONFLICT);
            }

            // 3. Validación de Cooldown en Servidor
            if ($tree->next_care_at && now()->lt($tree->next_care_at)) {
                return response()->json([
                    'error' => 'El arbol se encuentra en periodo de enfriamiento.',
                    'message' => 'El arbol se encuentra en periodo de enfriamiento.',
                    'next_care_at' => $tree->next_care_at->toISOString(),
                ], Response::HTTP_CONFLICT);
            }

            // 4. Aplicar Reglas de Cuidado y Progreso
            $tree->progress += 1;
            $tree->health = min(100, $tree->health + 20);

            $caresNeeded = $tree->seedType?->cares_per_level ?? 5;

            if ($tree->progress >= $caresNeeded) {
                $tree->level += 1;
                $tree->progress = 0;
            }

            if ($tree->level >= 10) {
                $tree->status = 'MATURE';
            }

            $now = now();
            $tree->last_cared_at = $now;
            $tree->next_care_at = $now->copy()->addMinutes(60);

            $tree->save();

            // 5. Respuesta JSON Unificada según el contrato oficial
            return response()->json([
                'message' => 'Cuidado aplicado con exito',
                'tree' => new TreeResource($tree),
            ], Response::HTTP_OK);
        });
    }

    public function harvest(Request $request, Tree $tree)
    {
        return DB::transaction(function () use ($request, $tree) {
            // 1. Bloquear registro para evitar doble cosecha concurrente
            $tree = Tree::where('id', $tree->id)->lockForUpdate()->firstOrFail();
            $user = $request->user();

            // 2. Validar propiedad del árbol
            if ($tree->user_id !== $user->id) {
                return response()->json([
                    'message' => 'Este arbol no te pertenece.',
                ], Response::HTTP_FORBIDDEN);
            }

            // 3. Validar estado (Solo MATURE puede cosecharse)
            if (strtoupper($tree->status) !== 'MATURE') {
                return response()->json([
                    'error' => 'Solo se pueden cosechar arboles maduros (MATURE).',
                    'message' => 'Solo se pueden cosechar arboles maduros (MATURE).',
                ], Response::HTTP_CONFLICT);
            }

            // 4. Calcular recompensa de monedas
            $reward = $tree->seedType?->harvest_reward ?? 10;

            // 5. Acreditar monedas al usuario
            $user->coins += $reward;
            $user->save();

            // 6. Marcar árbol como cosechado (HARVESTED)
            $tree->status = 'HARVESTED';
            $tree->save();

            // 7. Respuesta JSON unificada
            return response()->json([
                'message' => '¡Arbol cosechado con exito!',
                'coins_gained' => $reward,
                'user_coins' => $user->coins,
                'tree' => new TreeResource($tree),
            ], Response::HTTP_OK);
        });
    }
}
