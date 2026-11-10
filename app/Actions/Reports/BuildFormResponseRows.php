<?php

namespace App\Actions\Reports;

use App\Models\AcademicPeriod;
use App\Models\Review;
use App\Models\ReviewItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Closed reviews laid out like the responses sheet of the institutional Google
 * Form ("Monitoreo de Aulas Digitales"): same columns, same order, one row per
 * review. Criteria are matched by code; criteria added later go at the end.
 */
class BuildFormResponseRows
{
    /**
     * Columns of the form in their order: general data by key, criteria by code.
     *
     * @var array<string, string>
     */
    private const COLUMNS = [
        'timestamp' => 'Marca temporal',
        'email' => 'Dirección de correo electrónico',
        'score' => 'Puntuación',
        'program' => "I. DATOS GENERALES\n\n1.1. Nombre del programa de estudios",
        'campus' => '1.2. Sede',
        'subject' => '1.4. Nombre de la Asignatura',
        'learning_unit' => '1.5. Nombre de la Unidad Didáctica',
        'learning_outcome' => '1.6. Resultado de aprendizaje u objetivo',
        'cycle' => 'Ciclo',
        'section' => 'Sección',
        'date' => 'Fecha',
        'time' => 'Hora',
        'teacher' => 'Nombres y apellidos del docente',
        'reviewer' => 'Nombre del par observador',
        'enrolled_students' => 'Total de estudiantes matriculados',
        'R1' => "II. CRITERIOS DE SEGUIMIENTO DEL AULA DIGITAL\n\n2.1. Actividades y recursos del aula digital\n\nRecursos (R1)\nPublica la bienvenida a los estudiantes y presenta la asignatura.",
        'R2' => "Recursos (R2)\nPublica el Silabo.",
        'general_observation' => 'OBSERVACIONES PARA EL DOCENTE',
        'R3' => "Recursos (R3)\nPublica los lineamientos sobre las estrategias pedagógicas y didácticas.",
        'R4' => "Recursos (R4)\nPublica los lineamientos para la evaluación de los estudiantes.",
        'CONTENIDO' => "II. CRITERIOS DE SEGUIMIENTO DEL AULA DIGITAL\n\n2.2. Calidad de los contenidos de recursos y actividades del curso\n\nContenido\nPublica el contenido del tema semanal de acuerdo al avance silábico en el formato ppt del semestre en forma puntual (ppt, Word, pdf, entre otros).",
        'LECTURAS' => "Lecturas\nAgrega las lecturas adicionales  sugeridas según los contenidos de la semana.",
        'VIDEOS_TIC' => "Videos u otras herramientas TIC\nLos contenidos interactivos (vídeos otras herramientas TIC) están relacionados al tema de cada semana y dirigidos a alcanzar los resultados de aprendizaje u objetivos.",
        'ACTIVIDADES' => "Act.  (tareas, cuestionarios, foros o wikis)\nLas tareas y actividades encomendadas son claras y dirigidas para alcanzar los resultados de aprendizaje u objetivos.",
        'RETROALIMENTACION' => "Retroalimentación de las actividades\nPublica el solucionario de los exámenes y realiza la retroalimentación a las actividades encomendadas.",
        'period' => '1.3. Semestre',
    ];

    /**
     * @param  Collection<int, Review>  $reviews  Closed reviews with course, reviewer and items loaded.
     * @return array{headings: list<string>, rows: array<int, list<mixed>>}
     */
    public function handle(Collection $reviews, AcademicPeriod $period): array
    {
        $extraCriteria = $this->extraCriteria($reviews);

        $headings = [...array_values(self::COLUMNS), ...array_values($extraCriteria)];

        $rows = $reviews
            ->sortBy(fn (Review $review): string => $review->completed_at?->format('YmdHis') ?? '')
            ->map(function (Review $review) use ($period, $extraCriteria): array {
                $items = $review->items->keyBy('criterion_code');

                return [
                    ...array_map(fn (string $column): mixed => $this->value($review, $items, $period, $column), array_keys(self::COLUMNS)),
                    ...array_map(fn (string $code): ?string => $items->get($code)?->valueLabel(), array_keys($extraCriteria)),
                ];
            })
            ->values()
            ->all();

        return ['headings' => $headings, 'rows' => $rows];
    }

    /**
     * @param  SupportCollection<string, ReviewItem>  $items
     */
    private function value(Review $review, SupportCollection $items, AcademicPeriod $period, string $column): mixed
    {
        $course = $review->course;

        return match ($column) {
            'timestamp' => $review->completed_at?->format('d/m/Y H:i:s'),
            'email' => $review->reviewer?->email,
            'score' => $this->score($review),
            'program' => $course->program->name,
            'campus' => $course->campus->name,
            'subject' => $course->subject->name,
            'learning_unit' => $review->learning_unit_name,
            'learning_outcome' => $review->learning_outcome,
            'cycle' => $course->subject->cycle,
            'section' => $course->section,
            'date' => $review->reviewed_at?->format('d/m/Y'),
            'time' => $review->reviewed_at?->format('H:i'),
            'teacher' => $course->teacher?->full_name,
            'reviewer' => $review->reviewer?->name,
            'enrolled_students' => $review->enrolled_students,
            'general_observation' => $review->general_observation,
            'period' => $period->code,
            default => $items->get($column)?->valueLabel(),
        };
    }

    /**
     * Weighted points over the maximum, as Google Forms shows a quiz score ("30 / 36").
     */
    private function score(Review $review): ?string
    {
        if ($review->items->isEmpty()) {
            return null;
        }

        $maximum = $review->items->sum(fn (ReviewItem $item): float => $item->weight * $item->maxValue());
        $score = $review->items->sum(fn (ReviewItem $item): float => $item->weight * (float) $item->final_value);

        return $this->number($score).' / '.$this->number($maximum);
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * Criteria that are not part of the institutional form, in order of appearance.
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<string, string> Heading by criterion code.
     */
    private function extraCriteria(Collection $reviews): array
    {
        $extra = [];

        foreach ($reviews as $review) {
            foreach ($review->items as $item) {
                if (! isset(self::COLUMNS[$item->criterion_code]) && ! isset($extra[$item->criterion_code])) {
                    $extra[$item->criterion_code] = "{$item->criterion_name}\n{$item->criterion_description}";
                }
            }
        }

        return $extra;
    }
}
