<?php

namespace Database\Seeders;

use App\Actions\Reviews\GenerateStageReviews;
use App\Actions\Reviews\OpenReview;
use App\Enums\ObservationStatus;
use App\Enums\ReviewItemSource;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\ReviewItem;
use App\Models\ReviewStage;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo data to explore the system locally. Never runs in production.
 *
 * Every record is created with updateOrCreate, so the seeder can run many times.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $period = AcademicPeriod::query()->where('code', '2026-II')->firstOrFail();
        $systems = Program::query()->where('code', 'IS')->firstOrFail();
        $informatics = Program::query()->where('code', 'II')->firstOrFail();
        $novaCajamarca = Campus::query()->where('code', 'NC')->firstOrFail();

        $lima = Campus::updateOrCreate(['code' => 'LIM'], ['name' => 'Lima', 'is_active' => true]);
        $lima->programs()->syncWithoutDetaching([$systems->id, $informatics->id]);

        $admin = User::query()->where('role', Role::Admin)->orderBy('id')->firstOrFail();
        $reviewers = $this->reviewers();
        $teachers = $this->teachers();
        $subjects = $this->subjects($systems, $informatics);

        $courses = [
            ['ALG1', $novaCajamarca, '386C', 'HUANCARUNA', 29, 0, 2],
            ['ALG2', $novaCajamarca, '412A', 'VASQUEZ', 25, 0, 1],
            ['BD1', $novaCajamarca, '520B', 'RAMIREZ', 31, 1, 1],
            ['ISW1', $novaCajamarca, '610A', 'TORRES', 22, 1, 2],
            ['MD', $novaCajamarca, '215C', 'HUANCARUNA', 35, 0, 1],
            ['RED', $lima, '701A', 'CASTILLO', 27, 1, 1],
            ['WEB', $lima, '505A', 'SALAZAR', 33, 1, 1],
            ['SO', $lima, '402B', 'CASTILLO', 24, 0, 0],
        ];

        $created = [];

        foreach ($courses as [$subjectCode, $campus, $section, $teacherKey, $students, $reviewerIndex, $syllabusVersions]) {
            $subject = $subjects[$subjectCode];

            $course = Course::updateOrCreate(
                [
                    'academic_period_id' => $period->id,
                    'subject_id' => $subject->id,
                    'campus_id' => $campus->id,
                    'section' => $section,
                ],
                [
                    'program_id' => $subject->program_id,
                    'teacher_id' => $teachers[$teacherKey]->id,
                    'enrolled_students' => $students,
                    'moodle_course_id' => (string) (1000 + crc32($subjectCode.$section) % 9000),
                    'moodle_url' => 'https://auladigital.ucss.edu.pe/course/view.php?id='.(1000 + crc32($subjectCode.$section) % 9000),
                ],
            );

            $campus->reviewers()->syncWithoutDetaching([$reviewers[$reviewerIndex]->id]);

            $this->syllabi($course, $subject, $syllabusVersions, $admin);
            $created[$subjectCode] = $course;
        }

        $firstStage = $period->reviewStages()->where('number', 1)->first();

        if ($firstStage !== null) {
            $demoReviews = [
                ['ALG1', 0, [4, 4, 3, 4, 3, 2, 3, 4], 'El aula está organizada y publica la bienvenida, el sílabo y los lineamientos. Se recomienda agregar más lecturas complementarias en las semanas 3 y 4.', true, [
                    ['LECTURAS', 3, 'No se encontró la lectura complementaria de la semana 3.'],
                ]],
                ['MD', 0, [4, 3, 2, 1, 2, 0, 1, 2], 'Faltan los lineamientos de evaluación y las lecturas de la semana 2. Publicar los videos de apoyo de cada tema.', true, [
                    ['R4', null, 'No se publicaron los lineamientos para la evaluación de los estudiantes.'],
                    ['LECTURAS', 2, 'Falta la lectura adicional sugerida de la semana 2.'],
                    ['VIDEOS_TIC', 4, 'Los videos de la semana 4 no están relacionados con el tema de la sesión.'],
                ]],
                ['BD1', 1, [4, 4, 2], null, false, []],
            ];

            foreach ($demoReviews as [$subjectCode, $reviewerIndex, $values, $observation, $complete, $observations]) {
                if (isset($created[$subjectCode])) {
                    $this->review($created[$subjectCode], $firstStage, $reviewers[$reviewerIndex], $values, $observation, $complete, $observations);
                }
            }
        }

        // Same as the daily task: pending reviews for every stage whose opening date arrived.
        $period->reviewStages()->opened()->get()
            ->each(fn (ReviewStage $stage) => app(GenerateStageReviews::class)->handle($stage));
    }

    /**
     * Demo review of the first stage. Completed ones are left untouched on later runs.
     *
     * @param  list<int>  $values  Rating of each criterion in order.
     * @param  list<array{0: string, 1: int|null, 2: string}>  $observations  Criterion code, week and description.
     */
    private function review(Course $course, ReviewStage $stage, User $reviewer, array $values, ?string $observation, bool $complete, array $observations): void
    {
        $review = app(OpenReview::class)->handle($course, $stage, $reviewer);

        foreach ($observations as [$criterionCode, $week, $description]) {
            $review->observations()->firstOrCreate(
                ['description' => $description],
                [
                    'course_id' => $course->id,
                    'criterion_id' => $review->items()->where('criterion_code', $criterionCode)->value('criterion_id'),
                    'week_number' => $week,
                    'status' => ObservationStatus::Pending,
                    'created_by' => $reviewer->id,
                ],
            );
        }

        if ($review->isCompleted()) {
            return;
        }

        $review->items()->orderBy('id')->get()->each(function (ReviewItem $item, int $index) use ($values, $reviewer): void {
            if (! array_key_exists($index, $values)) {
                return;
            }

            $value = min((float) $values[$index], $item->maxValue());

            $item->update([
                'manual_value' => $value,
                'final_value' => $value,
                'source' => ReviewItemSource::Manual,
                'comment' => $value < $item->maxValue() ? 'No se encontró el recurso en todas las semanas revisadas.' : null,
                'evaluated_by' => $reviewer->id,
                'evaluated_at' => now(),
            ]);
        });

        $review->update(['general_observation' => $observation, 'reviewed_at' => now()->subDay()]);
        $review->recalculateScore();

        if ($complete) {
            $review->update(['status' => ReviewStatus::Completed, 'completed_at' => now()]);
        }
    }

    /**
     * @return list<User>
     */
    private function reviewers(): array
    {
        $password = config('monitoring.demo_password');

        return array_map(function (array $data) use ($password): User {
            $user = User::firstOrNew(['email' => $data['email']]);

            if (! $user->exists) {
                $user->forceFill(['password' => $password, 'email_verified_at' => now()]);
            }

            $user->forceFill(['name' => $data['name'], 'role' => Role::Reviewer, 'is_active' => true])->save();

            return $user;
        }, [
            ['name' => 'Jhordy Mondragón Saucedo', 'email' => 'jmondragons@ucss.edu.pe'],
            ['name' => 'María Fernanda Quispe Rojas', 'email' => 'mquispe@ucss.edu.pe'],
        ]);
    }

    /**
     * @return array<string, Teacher>
     */
    private function teachers(): array
    {
        $teachers = [
            'HUANCARUNA' => ['41234567', 'Wilson', 'Huancaruna Cubas'],
            'VASQUEZ' => ['42345678', 'Rosa Elena', 'Vásquez Díaz'],
            'RAMIREZ' => ['43456789', 'Carlos Alberto', 'Ramírez Peña'],
            'TORRES' => ['44567890', 'Ana Lucía', 'Torres Medina'],
            'CASTILLO' => ['45678901', 'Jorge Luis', 'Castillo Herrera'],
            'SALAZAR' => ['46789012', 'Patricia', 'Salazar Flores'],
        ];

        return collect($teachers)->map(fn (array $data): Teacher => Teacher::updateOrCreate(
            ['document_number' => $data[0]],
            [
                'first_name' => $data[1],
                'last_name' => $data[2],
                'email' => Str::lower(Str::ascii(Str::substr($data[1], 0, 1).Str::before($data[2], ' '))).'@ucss.edu.pe',
                'phone' => '9'.substr($data[0], 0, 8),
                'is_active' => true,
            ],
        ))->all();
    }

    /**
     * @return array<string, Subject>
     */
    private function subjects(Program $systems, Program $informatics): array
    {
        $subjects = [
            'ALG1' => [$systems, 'ALGORITMICA 1', 'III', 4],
            'ALG2' => [$systems, 'ALGORITMICA 2', 'IV', 4],
            'MD' => [$systems, 'MATEMÁTICA DISCRETA', 'II', 3],
            'BD1' => [$systems, 'BASE DE DATOS I', 'V', 4],
            'ISW1' => [$systems, 'INGENIERÍA DE SOFTWARE I', 'VI', 4],
            'RED' => [$systems, 'REDES DE COMPUTADORAS', 'VII', 4],
            'WEB' => [$informatics, 'PROGRAMACIÓN WEB', 'V', 4],
            'SO' => [$informatics, 'SISTEMAS OPERATIVOS', 'IV', 3],
        ];

        return collect($subjects)->map(fn (array $data, string $code): Subject => Subject::updateOrCreate(
            ['program_id' => $data[0]->id, 'code' => $code],
            ['name' => $data[1], 'cycle' => $data[2], 'credits' => $data[3], 'is_active' => true],
        ))->all();
    }

    /**
     * Create the requested number of syllabus versions with their planning.
     */
    private function syllabi(Course $course, Subject $subject, int $versions, User $uploader): void
    {
        for ($version = 1; $version <= $versions; $version++) {
            $path = "syllabi/{$course->id}/demo-silabo-v{$version}.pdf";
            Storage::disk('local')->put($path, $this->pdf("Sílabo {$subject->name} - Sección {$course->section} - Versión {$version}"));

            $syllabus = Syllabus::updateOrCreate(
                ['course_id' => $course->id, 'version' => $version],
                [
                    'file_path' => $path,
                    'original_name' => Str::slug("silabo {$subject->name} {$course->section}").($version > 1 ? "-v{$version}" : '').'.pdf',
                    'notes' => $version === 1 ? 'Carga inicial del semestre.' : 'Se reprogramaron los temas de la unidad 3.',
                    'is_current' => $version === $versions,
                    'uploaded_by' => $uploader->id,
                ],
            );

            $this->planning($syllabus, $subject);
        }
    }

    /**
     * Four learning units over 16 weeks plus the final exam week.
     */
    private function planning(Syllabus $syllabus, Subject $subject): void
    {
        $plans = $subject->code === 'ALG1' ? $this->algorithmicsPlan() : $this->genericPlan($subject->name);

        foreach ($plans as $index => [$unitName, $outcome, $topics]) {
            $startWeek = ($index * 4) + 1;

            $unit = $syllabus->learningUnits()->updateOrCreate(
                ['number' => $index + 1],
                ['name' => $unitName, 'learning_outcome' => $outcome, 'start_week' => $startWeek, 'end_week' => $startWeek + 3],
            );

            foreach ($topics as $offset => $topic) {
                $week = $startWeek + $offset;

                $syllabus->weeklyContents()->updateOrCreate(
                    ['week_number' => $week],
                    [
                        'learning_unit_id' => $unit->id,
                        'topic' => $topic,
                        'planned_activities' => $offset === 3 ? 'Evaluación de la unidad y foro de consultas.' : 'Práctica guiada y tarea semanal.',
                        'expected_resources' => 'Presentación (PPT) de la semana, lectura complementaria y video de apoyo.',
                    ],
                );
            }
        }

        $syllabus->weeklyContents()->updateOrCreate(
            ['week_number' => 17],
            [
                'learning_unit_id' => null,
                'topic' => 'Examen final y retroalimentación',
                'planned_activities' => 'Examen final.',
                'expected_resources' => 'Solucionario del examen y retroalimentación de actividades.',
            ],
        );
    }

    /**
     * @return list<array{0: string, 1: string, 2: list<string>}>
     */
    private function algorithmicsPlan(): array
    {
        return [
            ['Fundamentos de algoritmos', 'Comprende la lógica algorítmica y representa soluciones con pseudocódigo y diagramas de flujo.', [
                'Introducción a los algoritmos', 'Pseudocódigo y diagramas de flujo', 'Variables, tipos de datos y operadores', 'Evaluación de la unidad 1',
            ]],
            ['Instrucciones selectivas: if y switch', 'Elabora y desarrolla algoritmos utilizando estructuras selectivas.', [
                'Estructura selectiva simple y doble (if)', 'Selectivas anidadas', 'Selectiva múltiple (switch)', 'Evaluación de la unidad 2',
            ]],
            ['Estructuras repetitivas', 'Elabora y desarrolla algoritmos utilizando estructuras repetitivas en un lenguaje de programación.', [
                'Estructura while', 'Estructura do-while', 'Estructura for y contadores', 'Evaluación de la unidad 3',
            ]],
            ['Arreglos y funciones', 'Desarrolla algoritmos modulares que procesan arreglos unidimensionales.', [
                'Arreglos unidimensionales', 'Búsqueda y ordenamiento', 'Funciones y procedimientos', 'Proyecto final',
            ]],
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: list<string>}>
     */
    private function genericPlan(string $subjectName): array
    {
        $name = Str::title(Str::lower($subjectName));

        $stages = ['Fundamentos', 'Conceptos intermedios', 'Aplicaciones', 'Proyecto integrador'];

        return array_map(fn (string $stage, int $index): array => [
            "{$stage} de {$name}",
            'Aplica los contenidos de la unidad '.($index + 1)." de {$name} en casos prácticos.",
            [
                "{$stage}: tema 1",
                "{$stage}: tema 2",
                "{$stage}: tema 3",
                'Evaluación de la unidad '.($index + 1),
            ],
        ], $stages, array_keys($stages));
    }

    /**
     * Minimal valid one-page PDF so downloads open in any viewer.
     */
    private function pdf(string $text): string
    {
        $safeText = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($text));
        $stream = "BT /F1 16 Tf 60 760 Td ({$safeText}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
