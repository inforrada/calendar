<?php

declare(strict_types=1);

namespace App\Modules\SalesFunnel\Services;

use App\Modules\SalesFunnel\Models\Pipeline;
use App\Modules\SalesFunnel\Models\PipelineStage;
use Illuminate\Support\Facades\DB;

final class PipelineBootstrapService
{
    public function getOrCreateDefaultPipeline(): Pipeline
    {
        $existing = Pipeline::query()
            ->with('stages')
            ->where('is_default', true)
            ->where('is_active', true)
            ->first();

        if ($existing !== null && $existing->stages->isNotEmpty()) {
            return $existing;
        }

        return DB::transaction(static function (): Pipeline {
            $pipeline = Pipeline::query()->firstOrCreate(
                ['is_default' => true],
                [
                    'name' => 'Pipeline Comercial Principal',
                    'is_active' => true,
                ],
            );

            if ($pipeline->stages()->count() === 0) {
                $stages = [
                    ['name' => 'Contacto Inicial', 'slug' => 'contacto-inicial', 'position' => 1, 'win_probability' => 10, 'is_won' => false, 'is_lost' => false],
                    ['name' => 'Reunión Realizada', 'slug' => 'reunion-realizada', 'position' => 2, 'win_probability' => 25, 'is_won' => false, 'is_lost' => false],
                    ['name' => 'Propuesta Enviada', 'slug' => 'propuesta-enviada', 'position' => 3, 'win_probability' => 50, 'is_won' => false, 'is_lost' => false],
                    ['name' => 'Negociación', 'slug' => 'negociacion', 'position' => 4, 'win_probability' => 75, 'is_won' => false, 'is_lost' => false],
                    ['name' => 'Ganado', 'slug' => 'ganado', 'position' => 5, 'win_probability' => 100, 'is_won' => true, 'is_lost' => false],
                    ['name' => 'Perdido', 'slug' => 'perdido', 'position' => 6, 'win_probability' => 0, 'is_won' => false, 'is_lost' => true],
                ];

                foreach ($stages as $stage) {
                    PipelineStage::query()->create([
                        'pipeline_id' => $pipeline->id,
                        ...$stage,
                    ]);
                }
            }

            return $pipeline->load('stages');
        });
    }
}

