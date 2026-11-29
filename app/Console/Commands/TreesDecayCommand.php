<?php

namespace App\Console\Commands;

use App\Models\ActiveEffect;
use App\Models\Tree;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TreesDecayCommand extends Command
{
    /**
     * El nombre y firma del comando Artisan.
     *
     * @var string
     */
    protected $signature = 'trees:decay';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Aplica el deterioro de salud a los árboles activos (-20 de salud cada 24 horas sin cuidado) y expira los efectos activos vencidos.';

    /**
     * Ejecuta el comando.
     */
    public function handle(): int
    {
        $this->info('Iniciando proceso de deterioro de árboles y actualización de efectos...');

        DB::transaction(function () {
            // 1. Expirar efectos activos cuyo tiempo ha caducado
            $expiredEffectsCount = ActiveEffect::where('status', 'ACTIVE')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'EXPIRED']);

            $this->info("Efectos expirados actualizados: {$expiredEffectsCount}");

            // 2. Procesar el deterioro de salud de árboles activos
            $activeTrees = Tree::where('status', 'ACTIVE')->get();
            $decayedCount = 0;
            $deadCount = 0;

            foreach ($activeTrees as $tree) {
                // Tomar como referencia last_decay_at o last_cared_at o created_at
                $referenceTime = $tree->last_decay_at ?? $tree->last_cared_at ?? $tree->created_at;

                if (! $referenceTime) {
                    continue;
                }

                $hoursElapsed = (int) $referenceTime->diffInHours(now());

                // Se aplica deterioro por cada bloque completo de 24 horas
                if ($hoursElapsed >= 24) {
                    $daysElapsed = (int) floor($hoursElapsed / 24);
                    $healthLoss = $daysElapsed * 20;

                    $tree->health = max(0, $tree->health - $healthLoss);
                    $tree->last_decay_at = $referenceTime->copy()->addHours($daysElapsed * 24);

                    if ($tree->health <= 0) {
                        $tree->status = 'DEAD';
                        $deadCount++;
                    }

                    $tree->save();
                    $decayedCount++;
                }
            }

            $this->info("Árboles deteriorados: {$decayedCount} (Muertos: {$deadCount})");
        });

        $this->info('Proceso de deterioro completado con éxito.');

        return Command::SUCCESS;
    }
}
