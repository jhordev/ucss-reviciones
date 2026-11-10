<?php

namespace Database\Seeders;

use App\Enums\MoodleCheck;
use App\Enums\VerificationMode;
use App\Models\AcademicPeriod;
use App\Models\Criterion;
use App\Models\CriterionCategory;
use App\Models\RatingScale;
use Illuminate\Database\Seeder;

/**
 * Institutional instrument "Monitoreo de Aulas Digitales" (Google Form 2026-II).
 */
class EvaluationInstrumentSeeder extends Seeder
{
    public function run(): void
    {
        $scale = RatingScale::updateOrCreate(
            ['name' => 'Frecuencia'],
            ['description' => 'Escala de frecuencia de cinco niveles del formulario institucional.', 'is_active' => true],
        );

        foreach (['Nunca', 'Casi nunca', 'A veces', 'Casi siempre', 'Siempre'] as $value => $label) {
            $scale->options()->updateOrCreate(
                ['value' => $value],
                ['label' => $label, 'sort_order' => $value],
            );
        }

        $resources = CriterionCategory::updateOrCreate(
            ['code' => '2.1'],
            ['name' => 'Actividades y recursos del aula digital', 'sort_order' => 1],
        );

        $contents = CriterionCategory::updateOrCreate(
            ['code' => '2.2'],
            ['name' => 'Calidad de los contenidos de recursos y actividades del curso', 'sort_order' => 2],
        );

        $criteria = [
            [$resources, 'R1', 'Recursos (R1)', 'Publica la bienvenida a los estudiantes y presenta la asignatura.', VerificationMode::Mixed, [1], MoodleCheck::Welcome],
            [$resources, 'R2', 'Recursos (R2)', 'Publica el sílabo.', VerificationMode::Mixed, [1], MoodleCheck::Syllabus],
            [$resources, 'R3', 'Recursos (R3)', 'Publica los lineamientos sobre las estrategias pedagógicas y didácticas.', VerificationMode::Mixed, [1], MoodleCheck::PedagogicalGuidelines],
            [$resources, 'R4', 'Recursos (R4)', 'Publica los lineamientos para la evaluación de los estudiantes.', VerificationMode::Mixed, [1], MoodleCheck::EvaluationGuidelines],
            [$contents, 'CONTENIDO', 'Contenido', 'Publica el contenido del tema semanal de acuerdo al avance silábico en el formato ppt del semestre en forma puntual (ppt, Word, pdf, entre otros).', VerificationMode::Mixed, [1, 2, 3], MoodleCheck::WeeklyContent],
            [$contents, 'LECTURAS', 'Lecturas', 'Agrega las lecturas adicionales sugeridas según los contenidos de la semana.', VerificationMode::Mixed, [1, 2, 3], MoodleCheck::WeeklyReadings],
            [$contents, 'VIDEOS_TIC', 'Videos u otras herramientas TIC', 'Los contenidos interactivos (videos u otras herramientas TIC) están relacionados al tema de cada semana y dirigidos a alcanzar los resultados de aprendizaje u objetivos.', VerificationMode::Mixed, [1, 2, 3], MoodleCheck::WeeklyVideos],
            [$contents, 'ACTIVIDADES', 'Act. (tareas, cuestionarios, foros o wikis)', 'Las tareas y actividades encomendadas son claras y dirigidas para alcanzar los resultados de aprendizaje u objetivos.', VerificationMode::Manual, [1, 2, 3], MoodleCheck::WeeklyActivities],
            [$contents, 'RETROALIMENTACION', 'Retroalimentación de las actividades', 'Publica el solucionario de los exámenes y realiza la retroalimentación a las actividades encomendadas.', VerificationMode::Mixed, [2, 3], MoodleCheck::Feedback],
        ];

        $stages = AcademicPeriod::firstWhere('code', '2026-II')?->reviewStages()->get()->keyBy('number');

        foreach ($criteria as $order => [$category, $code, $name, $description, $mode, $stageNumbers, $moodleCheck]) {
            $criterion = Criterion::withTrashed()->updateOrCreate(
                ['code' => $code],
                [
                    'criterion_category_id' => $category->id,
                    'rating_scale_id' => $scale->id,
                    'name' => $name,
                    'description' => $description,
                    'weight' => 1,
                    'verification_mode' => $mode,
                    'moodle_check' => $moodleCheck,
                    'is_required' => true,
                    'sort_order' => $order + 1,
                    'is_active' => true,
                ],
            );

            if ($stages !== null) {
                $criterion->reviewStages()->syncWithoutDetaching(
                    $stages->only($stageNumbers)->pluck('id'),
                );
            }
        }
    }
}
