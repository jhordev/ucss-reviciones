<?php

namespace Database\Seeders;

use App\Enums\AcademicPeriodStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Program;
use Illuminate\Database\Seeder;

class AcademicCatalogSeeder extends Seeder
{
    /**
     * Seed the institutional catalog taken from the monitoring form.
     */
    public function run(): void
    {
        $programs = collect([
            ['code' => 'IS', 'name' => 'Ingeniería de Sistemas'],
            ['code' => 'II', 'name' => 'Ingeniería Informática'],
        ])->map(fn (array $program): Program => Program::updateOrCreate(
            ['code' => $program['code']],
            ['name' => $program['name'], 'is_active' => true],
        ));

        $campus = Campus::updateOrCreate(
            ['code' => 'NC'],
            ['name' => 'Nueva Cajamarca', 'is_active' => true],
        );

        $campus->programs()->syncWithoutDetaching($programs->pluck('id'));

        $period = AcademicPeriod::updateOrCreate(
            ['code' => '2026-II'],
            [
                'name' => 'Semestre Académico 2026-II',
                'starts_on' => '2026-08-24',
                'ends_on' => '2026-12-20',
                'total_weeks' => 17,
                'status' => AcademicPeriodStatus::Active,
            ],
        );

        foreach ([
            ['number' => 1, 'name' => 'Primera revisión', 'start_week' => 1, 'end_week' => 6, 'opens_on' => '2026-08-24', 'closes_on' => '2026-10-04'],
            ['number' => 2, 'name' => 'Segunda revisión', 'start_week' => 7, 'end_week' => 12, 'opens_on' => '2026-10-05', 'closes_on' => '2026-11-15'],
            ['number' => 3, 'name' => 'Tercera revisión', 'start_week' => 13, 'end_week' => 17, 'opens_on' => '2026-11-16', 'closes_on' => '2026-12-20'],
        ] as $stage) {
            $period->reviewStages()->updateOrCreate(
                ['number' => $stage['number']],
                $stage,
            );
        }
    }
}
