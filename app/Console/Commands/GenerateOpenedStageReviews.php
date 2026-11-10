<?php

namespace App\Console\Commands;

use App\Actions\Reviews\GenerateStageReviews;
use App\Models\ReviewStage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reviews:generate')]
#[Description('Genera las revisiones pendientes de las etapas cuya fecha de apertura ya llegó')]
class GenerateOpenedStageReviews extends Command
{
    /**
     * Runs every day. Stages without criteria are skipped until they are configured.
     */
    public function handle(GenerateStageReviews $generateStageReviews): int
    {
        $total = 0;

        ReviewStage::query()
            ->opened()
            ->whereHas('criteria', fn ($query) => $query->where('is_active', true))
            ->with('academicPeriod:id,code')
            ->orderBy('opens_on')
            ->each(function (ReviewStage $stage) use ($generateStageReviews, &$total): void {
                $created = $generateStageReviews->handle($stage);
                $total += $created;

                if ($created > 0) {
                    $this->components->info("{$stage->academicPeriod->code} · Etapa {$stage->number}: {$created} revisiones pendientes generadas.");
                }
            });

        $this->components->info("Total de revisiones generadas: {$total}.");

        return self::SUCCESS;
    }
}
