<?php

namespace App\Enums;

/**
 * Automatic check run against the Moodle course to propose a rating for a criterion.
 *
 * "Course" checks look for one item anywhere in the course (usually the general
 * section). "Weekly" checks look for matching items in every evaluable week of the stage.
 */
enum MoodleCheck: string
{
    case Welcome = 'welcome';
    case Syllabus = 'syllabus';
    case PedagogicalGuidelines = 'pedagogical_guidelines';
    case EvaluationGuidelines = 'evaluation_guidelines';
    case WeeklyContent = 'weekly_content';
    case WeeklyReadings = 'weekly_readings';
    case WeeklyVideos = 'weekly_videos';
    case WeeklyActivities = 'weekly_activities';
    case Feedback = 'feedback';

    public function label(): string
    {
        return match ($this) {
            self::Welcome => 'Bienvenida y presentación de la asignatura',
            self::Syllabus => 'Sílabo publicado',
            self::PedagogicalGuidelines => 'Lineamientos de estrategias pedagógicas y didácticas',
            self::EvaluationGuidelines => 'Lineamientos de evaluación',
            self::WeeklyContent => 'Contenido de cada semana (PPT, PDF, Word...)',
            self::WeeklyReadings => 'Lecturas de cada semana',
            self::WeeklyVideos => 'Videos o herramientas TIC de cada semana',
            self::WeeklyActivities => 'Actividades de cada semana (tareas, cuestionarios, foros, wikis)',
            self::Feedback => 'Solucionarios y retroalimentación',
        };
    }

    /**
     * Weekly checks are measured week by week; the others are a single presence check.
     */
    public function isWeekly(): bool
    {
        return in_array($this, [self::WeeklyContent, self::WeeklyReadings, self::WeeklyVideos, self::WeeklyActivities, self::Feedback], true);
    }

    /**
     * Moodle module types (modname) that can satisfy the check.
     *
     * @return list<string>
     */
    public function moduleTypes(): array
    {
        return match ($this) {
            self::Welcome => ['label', 'page', 'forum', 'resource', 'url', 'book', 'h5pactivity'],
            self::Syllabus, self::PedagogicalGuidelines, self::EvaluationGuidelines => ['resource', 'url', 'page', 'folder', 'book'],
            self::WeeklyContent => ['resource', 'folder', 'page', 'book'],
            self::WeeklyReadings => ['resource', 'url', 'page', 'folder', 'book'],
            self::WeeklyVideos => ['url', 'page', 'h5pactivity', 'resource', 'lti', 'label'],
            self::WeeklyActivities => ['assign', 'quiz', 'forum', 'wiki', 'workshop', 'lesson', 'h5pactivity', 'choice', 'glossary'],
            self::Feedback => ['resource', 'url', 'page', 'folder', 'forum', 'assign', 'quiz'],
        };
    }

    /**
     * Words searched in the item name (accents and case are ignored). Null = any name.
     *
     * @return list<string>|null
     */
    public function keywords(): ?array
    {
        return match ($this) {
            self::Welcome => ['bienvenid', 'presentacion'],
            self::Syllabus => ['silabo', 'syllabus'],
            self::PedagogicalGuidelines => ['estrategia', 'pedagogic', 'didactic', 'metodolog'],
            self::EvaluationGuidelines => ['evaluacion', 'rubrica', 'calificacion'],
            self::WeeklyContent, self::WeeklyActivities => null,
            self::WeeklyReadings => ['lectura', 'reading', 'articulo', 'complementari'],
            self::WeeklyVideos => ['video', 'youtube', 'vimeo', 'genially', 'h5p', 'kahoot', 'padlet', 'tic'],
            self::Feedback => ['solucionario', 'retroaliment', 'feedback', 'solucion', 'respuestas'],
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
