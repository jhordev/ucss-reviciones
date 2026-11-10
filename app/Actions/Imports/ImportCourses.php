<?php

namespace App\Actions\Imports;

use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Registers digital classrooms from a spreadsheet (first sheet, first row with
 * the column names of the template).
 *
 * Every row is checked before saving anything: if any row has errors nothing
 * is imported and each problem is reported with its row number. An existing
 * classroom (same period, subject, campus and section) is updated; empty
 * optional cells keep its current values. Subjects and teachers that do not
 * exist yet are created when the row brings their data.
 */
class ImportCourses
{
    /**
     * Template columns: key => heading. Required ones end with "*".
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'period' => 'Semestre*',
        'campus' => 'Sede*',
        'program' => 'Programa*',
        'subject_code' => 'Código asignatura*',
        'subject_name' => 'Asignatura',
        'cycle' => 'Ciclo',
        'credits' => 'Créditos',
        'section' => 'Sección*',
        'teacher_document' => 'DNI docente',
        'teacher_last_name' => 'Apellidos docente',
        'teacher_first_name' => 'Nombres docente',
        'teacher_email' => 'Correo docente',
        'enrolled_students' => 'Matriculados',
        'moodle_course_id' => 'ID Moodle',
        'moodle_url' => 'Enlace del aula',
    ];

    /**
     * Other accepted names for the columns (already normalized).
     *
     * @var array<string, string>
     */
    private const ALIASES = [
        'programa de estudios' => 'program',
        'codigo de asignatura' => 'subject_code',
        'codigo' => 'subject_code',
        'nombre de la asignatura' => 'subject_name',
        'seccion' => 'section',
        'documento docente' => 'teacher_document',
        'dni' => 'teacher_document',
        'estudiantes matriculados' => 'enrolled_students',
        'id del curso en moodle' => 'moodle_course_id',
        'enlace moodle' => 'moodle_url',
    ];

    public function __construct(private SpreadsheetReader $reader) {}

    /**
     * @return array{created: int, updated: int, subjects: int, teachers: int}
     *
     * @throws ValidationException
     */
    public function handle(UploadedFile $file): array
    {
        $plans = $this->plan($this->reader->rows($file, self::COLUMNS, self::ALIASES));

        return DB::transaction(fn (): array => $this->save($plans));
    }

    /**
     * Validate every row and resolve what to save.
     *
     * @param  array<int, array<string, string|null>>  $rows  Rows by Excel row number.
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    private function plan(array $rows): array
    {
        $periods = AcademicPeriod::query()->get(['id', 'code'])->keyBy(fn (AcademicPeriod $period): string => Str::lower($period->code));
        $campuses = $this->reader->keyByCodeAndName(Campus::query()->with('programs:id')->get(['id', 'code', 'name']));
        $programs = $this->reader->keyByCodeAndName(Program::query()->get(['id', 'code', 'name']));

        $plans = [];
        $errors = [];
        $seenCourses = [];
        $newSubjects = [];
        $newTeachers = [];

        foreach ($rows as $rowNumber => $row) {
            $problems = $this->reader->missingProblems($row, self::COLUMNS);

            $period = $row['period'] !== null ? $periods->get(Str::lower($row['period'])) : null;
            $campus = $row['campus'] !== null ? $campuses->get(Str::lower($row['campus'])) : null;
            $program = $row['program'] !== null ? $programs->get(Str::lower($row['program'])) : null;

            if ($row['period'] !== null && $period === null) {
                $problems[] = "el semestre «{$row['period']}» no existe";
            }

            if ($row['campus'] !== null && $campus === null) {
                $problems[] = "la sede «{$row['campus']}» no existe";
            }

            if ($row['program'] !== null && $program === null) {
                $problems[] = "el programa «{$row['program']}» no existe";
            }

            if ($campus instanceof Campus && $program instanceof Program && ! $campus->programs->contains('id', $program->id)) {
                $problems[] = "el programa {$program->name} no se dicta en la sede {$campus->name}";
            }

            $problems = [...$problems, ...$this->fieldProblems($row)];

            $subjectId = null;
            $subjectKey = null;

            if ($program instanceof Program && $row['subject_code'] !== null) {
                $subjectId = Subject::query()->where('program_id', $program->id)->where('code', $row['subject_code'])->value('id');
                $subjectKey = $program->id.'|'.Str::lower($row['subject_code']);

                if ($subjectId === null && ! isset($newSubjects[$subjectKey])) {
                    if ($row['subject_name'] === null || $row['cycle'] === null) {
                        $problems[] = "la asignatura {$row['subject_code']} no existe en el programa: indica su nombre y ciclo para registrarla";
                    } else {
                        $newSubjects[$subjectKey] = [
                            'program_id' => $program->id,
                            'code' => $row['subject_code'],
                            'name' => $row['subject_name'],
                            'cycle' => $row['cycle'],
                            'credits' => $row['credits'] !== null ? (int) $row['credits'] : null,
                            'is_active' => true,
                        ];
                    }
                }
            }

            $teacherId = null;

            if ($row['teacher_document'] !== null) {
                $teacher = Teacher::query()->where('document_number', $row['teacher_document'])->first(['id']);
                $teacherId = $teacher?->id;

                if ($teacher === null && ! isset($newTeachers[$row['teacher_document']])) {
                    $emailTaken = $row['teacher_email'] !== null && (
                        Teacher::query()->where('email', $row['teacher_email'])->exists()
                        || collect($newTeachers)->contains('email', $row['teacher_email'])
                    );

                    if ($row['teacher_last_name'] === null || $row['teacher_first_name'] === null) {
                        $problems[] = "el docente con DNI {$row['teacher_document']} no existe: indica sus apellidos y nombres para registrarlo";
                    } elseif ($emailTaken) {
                        $problems[] = "el correo {$row['teacher_email']} ya pertenece a otro docente";
                    } else {
                        $newTeachers[$row['teacher_document']] = [
                            'document_number' => $row['teacher_document'],
                            'last_name' => $row['teacher_last_name'],
                            'first_name' => $row['teacher_first_name'],
                            'email' => $row['teacher_email'],
                            'is_active' => true,
                        ];
                    }
                }
            }

            if ($period !== null && $campus !== null && $subjectKey !== null && $row['section'] !== null) {
                $courseKey = $period->id.'|'.$campus->id.'|'.$subjectKey.'|'.Str::lower($row['section']);

                if (isset($seenCourses[$courseKey])) {
                    $problems[] = "el aula está repetida (también en la fila {$seenCourses[$courseKey]})";
                }

                $seenCourses[$courseKey] = $rowNumber;
            }

            if ($problems !== []) {
                $errors[$rowNumber] = $problems;

                continue;
            }

            if ($period === null || $campus === null || $program === null || $subjectKey === null || $row['section'] === null) {
                continue;
            }

            $plans[] = [
                'academic_period_id' => $period->id,
                'campus_id' => $campus->id,
                'program_id' => $program->id,
                'subject_id' => $subjectId,
                'subject_key' => $subjectKey,
                'new_subject' => $subjectId === null ? ($newSubjects[$subjectKey] ?? null) : null,
                'section' => $row['section'],
                'teacher_id' => $teacherId,
                'teacher_document' => $row['teacher_document'],
                'new_teacher' => $teacherId === null && $row['teacher_document'] !== null ? ($newTeachers[$row['teacher_document']] ?? null) : null,
                'enrolled_students' => $row['enrolled_students'] !== null ? (int) $row['enrolled_students'] : null,
                'moodle_course_id' => $row['moodle_course_id'],
                'moodle_url' => $row['moodle_url'],
            ];
        }

        $this->reader->failIfAny($errors);

        return $plans;
    }

    /**
     * Format checks of the free-text cells.
     *
     * @param  array<string, string|null>  $row
     * @return list<string>
     */
    private function fieldProblems(array $row): array
    {
        $problems = $this->reader->lengthProblems($row, self::COLUMNS, [
            'section' => 20, 'subject_code' => 30, 'cycle' => 10, 'teacher_document' => 20,
            'moodle_course_id' => 50, 'moodle_url' => 255, 'subject_name' => 255,
        ]);

        if ($row['enrolled_students'] !== null && (! ctype_digit($row['enrolled_students']) || (int) $row['enrolled_students'] > 1000)) {
            $problems[] = 'matriculados debe ser un número entre 0 y 1000';
        }

        if ($row['credits'] !== null && (! ctype_digit($row['credits']) || (int) $row['credits'] > 30)) {
            $problems[] = 'créditos debe ser un número entre 0 y 30';
        }

        if ($row['moodle_url'] !== null && (filter_var($row['moodle_url'], FILTER_VALIDATE_URL) === false || ! Str::startsWith(Str::lower($row['moodle_url']), ['http://', 'https://']))) {
            $problems[] = 'el enlace del aula no es una dirección web válida';
        }

        if ($row['teacher_email'] !== null && filter_var($row['teacher_email'], FILTER_VALIDATE_EMAIL) === false) {
            $problems[] = 'el correo del docente no es válido';
        }

        return $problems;
    }

    /**
     * @param  list<array<string, mixed>>  $plans
     * @return array{created: int, updated: int, subjects: int, teachers: int}
     */
    private function save(array $plans): array
    {
        $result = ['created' => 0, 'updated' => 0, 'subjects' => 0, 'teachers' => 0];
        $subjectIds = [];
        $teacherIds = [];

        foreach ($plans as $plan) {
            $subjectId = $plan['subject_id'];

            if ($subjectId === null) {
                $subjectId = $subjectIds[$plan['subject_key']] ??= tap(Subject::create($plan['new_subject']), function () use (&$result): void {
                    $result['subjects']++;
                })->id;
            }

            $teacherId = $plan['teacher_id'];

            if ($teacherId === null && $plan['new_teacher'] !== null) {
                $teacherId = $teacherIds[$plan['teacher_document']] ??= tap(Teacher::create($plan['new_teacher']), function () use (&$result): void {
                    $result['teachers']++;
                })->id;
            }

            $course = Course::query()->firstOrNew([
                'academic_period_id' => $plan['academic_period_id'],
                'subject_id' => $subjectId,
                'campus_id' => $plan['campus_id'],
                'section' => $plan['section'],
            ]);

            $course->fill(array_filter([
                'program_id' => $plan['program_id'],
                'teacher_id' => $teacherId,
                'enrolled_students' => $plan['enrolled_students'] ?? ($course->exists ? null : 0),
                'moodle_course_id' => $plan['moodle_course_id'],
                'moodle_url' => $plan['moodle_url'],
            ], fn (mixed $value): bool => $value !== null));

            $result[$course->exists ? 'updated' : 'created']++;
            $course->save();
        }

        return $result;
    }
}
