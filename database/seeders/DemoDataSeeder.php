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
use App\Models\MailSetting;
use App\Models\Observation;
use App\Models\ObservationFollowUp;
use App\Models\Program;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\ReviewStage;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Teacher;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo data to show the whole monitoring flow of the 2026-II semester:
 * stage 1 closed with observations, stage 2 closed with the follow-up of those
 * observations plus new ones, and stage 3 pending. Also two campus coordinators.
 *
 * Runs automatically only in the local environment; elsewhere run it explicitly with
 * `php artisan db:seed --class=DemoDataSeeder --force`. Every record is created with
 * updateOrCreate / firstOrCreate and closed reviews are left untouched, so it can run many times.
 */
class DemoDataSeeder extends Seeder
{
    /**
     * Per course: subject, campus, section, teacher, students, reviewer and syllabus versions,
     * then each closed stage as [ratings, general observation, observations, follow-ups].
     *
     * Ratings follow the order of the criteria of the stage (0 Nunca … 4 Siempre).
     * Observations: [criterion code, week, description].
     * Follow-ups (stage 2): new status and comment for each stage 1 observation, in order.
     *
     * @var list<array<string, mixed>>
     */
    private const COURSES = [
        [
            'subject' => 'ALG1', 'campus' => 'NC', 'section' => '386C', 'teacher' => 'HUANCARUNA', 'students' => 29, 'reviewer' => 0, 'syllabi' => 2,
            'stage1' => [[4, 4, 3, 4, 3, 2, 3, 4], 'El aula está organizada y publica la bienvenida, el sílabo y los lineamientos. Se recomienda agregar más lecturas complementarias en las semanas 3 y 4.', [
                ['LECTURAS', 3, 'No se encontró la lectura complementaria de la semana 3.'],
            ]],
            'stage2' => [[4, 4, 3, 4, 2], 'Se subsanó la lectura pendiente. Las actividades están al día; falta retroalimentar por escrito las tareas de la unidad 3.', [
                ['RETROALIMENTACION', 9, 'Las tareas de la semana 9 no tienen retroalimentación escrita para los estudiantes.'],
            ], [
                [ObservationStatus::Resolved, 'Se publicó la lectura complementaria de la semana 3.'],
            ]],
        ],
        [
            'subject' => 'MD', 'campus' => 'NC', 'section' => '215C', 'teacher' => 'HUANCARUNA', 'students' => 35, 'reviewer' => 0, 'syllabi' => 1,
            'stage1' => [[4, 3, 2, 1, 2, 0, 1, 2], 'Faltan los lineamientos de evaluación y las lecturas de la semana 2. Publicar los videos de apoyo de cada tema.', [
                ['R4', null, 'No se publicaron los lineamientos para la evaluación de los estudiantes.'],
                ['LECTURAS', 2, 'Falta la lectura adicional sugerida de la semana 2.'],
                ['VIDEOS_TIC', 4, 'Los videos de la semana 4 no están relacionados con el tema de la sesión.'],
            ]],
            'stage2' => [[3, 2, 2, 3, 1], 'Se publicaron los lineamientos de evaluación. Siguen pendientes los videos de apoyo y la retroalimentación de las actividades.', [
                ['RETROALIMENTACION', 8, 'Los cuestionarios de la semana 8 no muestran la retroalimentación de las respuestas.'],
                ['LECTURAS', 10, 'No se publicó la lectura complementaria de la semana 10.'],
            ], [
                [ObservationStatus::Resolved, 'Los lineamientos de evaluación ya están publicados en la sección general.'],
                [ObservationStatus::PartiallyResolved, 'Se agregó una lectura, pero no corresponde al tema 2 de la semana.'],
                [ObservationStatus::NotResolved, 'Los videos de la semana 4 siguen sin relación con la sesión.'],
            ]],
        ],
        [
            'subject' => 'ALG2', 'campus' => 'NC', 'section' => '412A', 'teacher' => 'VASQUEZ', 'students' => 25, 'reviewer' => 0, 'syllabi' => 1,
            'stage1' => [[4, 4, 4, 4, 4, 3, 4, 4], 'Aula muy completa y ordenada por semanas. Buen trabajo.', []],
            'stage2' => [[4, 3, 4, 4, 4], 'Mantiene el orden y la retroalimentación oportuna. Solo falta una lectura.', [
                ['LECTURAS', 11, 'Falta la lectura complementaria de la semana 11.'],
            ], []],
        ],
        [
            'subject' => 'BD1', 'campus' => 'NC', 'section' => '520B', 'teacher' => 'RAMIREZ', 'students' => 31, 'reviewer' => 0, 'syllabi' => 1,
            'stage1' => [[4, 4, 3, 3, 3, 2, 2, 3], 'El aula cumple con lo básico. El foro de la semana 5 debe incluir la consigna y la rúbrica.', [
                ['ACTIVIDADES', 5, 'El foro de la semana 5 no tiene consigna ni criterios de evaluación.'],
            ]],
            'stage2' => [[3, 3, 2, 3, 2], 'Mejoró el foro, pero aún sin rúbrica. Se requieren videos de apoyo en la unidad 3.', [
                ['VIDEOS_TIC', 9, 'No hay videos ni herramientas TIC de apoyo en la semana 9.'],
            ], [
                [ObservationStatus::PartiallyResolved, 'El foro ya tiene consigna, pero sigue sin rúbrica de evaluación.'],
            ]],
        ],
        [
            'subject' => 'ISW1', 'campus' => 'NC', 'section' => '610A', 'teacher' => 'TORRES', 'students' => 22, 'reviewer' => 1, 'syllabi' => 2,
            'stage1' => [[4, 4, 4, 3, 4, 4, 3, 4], 'Aula bien estructurada. Completar los lineamientos del trabajo final.', [
                ['R4', null, 'Los lineamientos del trabajo final están incompletos (falta la rúbrica).'],
            ]],
            'stage2' => [[4, 4, 4, 4, 4], 'Se completaron los lineamientos. El aula cumple con todos los criterios de la etapa.', [], [
                [ObservationStatus::Resolved, 'Se publicó la rúbrica del trabajo final.'],
            ]],
        ],
        [
            'subject' => 'WEB', 'campus' => 'NC', 'section' => '505A', 'teacher' => 'SALAZAR', 'students' => 33, 'reviewer' => 1, 'syllabi' => 1,
            'stage1' => [[3, 3, 2, 2, 3, 2, 2, 3], 'Faltan materiales de la semana 3 y la tarea de la semana 6 no tiene fecha de entrega.', [
                ['CONTENIDO', 3, 'No se publicó la presentación (PPT) de la semana 3.'],
                ['ACTIVIDADES', 6, 'La tarea de la semana 6 no tiene fecha de entrega ni instrucciones.'],
            ]],
            'stage2' => [[3, 2, 3, 3, 2], 'Se corrigió la tarea de la semana 6. La presentación de la semana 3 está en proceso.', [
                ['RETROALIMENTACION', 10, 'La práctica calificada de la semana 10 no tiene retroalimentación.'],
            ], [
                [ObservationStatus::InProgress, 'El docente indicó que subirá la presentación esta semana.'],
                [ObservationStatus::Resolved, 'La tarea ya tiene fecha de entrega e instrucciones.'],
            ]],
        ],
        [
            'subject' => 'RED', 'campus' => 'LIM', 'section' => '701A', 'teacher' => 'CASTILLO', 'students' => 27, 'reviewer' => 1, 'syllabi' => 1,
            'stage1' => [[4, 4, 4, 4, 3, 3, 4, 4], 'Aula completa. Se sugiere más lecturas complementarias.', []],
            'stage2' => [[4, 4, 3, 4, 3], 'Buen avance. Reemplazar el video de la semana 8 que ya no está disponible.', [
                ['VIDEOS_TIC', 8, 'El enlace del video de la semana 8 está roto.'],
            ], []],
        ],
        [
            'subject' => 'SO', 'campus' => 'LIM', 'section' => '402B', 'teacher' => 'CASTILLO', 'students' => 24, 'reviewer' => 1, 'syllabi' => 0,
            'stage1' => [[2, 3, 2, 1, 2, 1, 1, 2], 'El aula tiene varios recursos pendientes: lineamientos, contenidos de la semana 2 y el foro de la semana 4.', [
                ['R4', null, 'No se publicaron los lineamientos de evaluación.'],
                ['CONTENIDO', 2, 'No se publicó el material de la semana 2.'],
                ['ACTIVIDADES', 4, 'El foro de la semana 4 no se habilitó.'],
            ]],
            'stage2' => [[2, 2, 1, 2, 1], 'Persisten la mayoría de observaciones. Se coordinará con el docente para su subsanación.', [
                ['LECTURAS', 7, 'No hay lecturas complementarias desde la semana 7.'],
                ['RETROALIMENTACION', 9, 'Las actividades de la semana 9 no tienen retroalimentación.'],
            ], [
                [ObservationStatus::NotResolved, 'Siguen sin publicarse los lineamientos de evaluación.'],
                [ObservationStatus::PartiallyResolved, 'Se publicó el PPT, pero falta la guía de práctica de la semana 2.'],
                [ObservationStatus::NotResolved, 'El foro de la semana 4 sigue sin habilitarse.'],
            ]],
        ],
    ];

    /** Date of each closed stage's reviews, inside the stage window of 2026-II. */
    private const REVIEW_DATES = [1 => '2026-09-28 09:00', 2 => '2026-11-10 09:00'];

    public function run(): void
    {
        $period = AcademicPeriod::query()->where('code', '2026-II')->firstOrFail();
        $systems = Program::query()->where('code', 'IS')->firstOrFail();
        $informatics = Program::query()->where('code', 'II')->firstOrFail();

        $campuses = [
            'NC' => Campus::query()->where('code', 'NC')->firstOrFail(),
            'LIM' => Campus::updateOrCreate(['code' => 'LIM'], ['name' => 'Lima', 'is_active' => true]),
        ];

        foreach ($campuses as $campus) {
            $campus->programs()->syncWithoutDetaching([$systems->id, $informatics->id]);
        }

        $admin = User::query()->where('role', Role::Admin)->orderBy('id')->firstOrFail();
        $reviewers = $this->reviewers();
        $this->coordinators($campuses, $systems, $informatics);
        $teachers = $this->teachers();
        $subjects = $this->subjects($systems, $informatics);
        $stages = $period->reviewStages()->orderBy('number')->get()->keyBy('number');

        foreach (self::COURSES as $index => $data) {
            $subject = $subjects[$data['subject']];
            $campus = $campuses[$data['campus']];
            $reviewer = $reviewers[$data['reviewer']];
            $moodleId = 1000 + crc32($data['subject'].$data['section']) % 9000;

            $course = Course::updateOrCreate(
                [
                    'academic_period_id' => $period->id,
                    'subject_id' => $subject->id,
                    'campus_id' => $campus->id,
                    'section' => $data['section'],
                ],
                [
                    'program_id' => $subject->program_id,
                    'teacher_id' => $teachers[$data['teacher']]->id,
                    'enrolled_students' => $data['students'],
                    'moodle_course_id' => (string) $moodleId,
                    'moodle_url' => "https://auladigital.ucss.edu.pe/course/view.php?id={$moodleId}",
                ],
            );

            $campus->reviewers()->syncWithoutDetaching([$reviewer->id]);
            $this->syllabi($course, $subject, $data['syllabi'], $admin);

            foreach ([1, 2] as $number) {
                if (! $stages->has($number)) {
                    continue;
                }

                [$values, $general, $observations] = $data["stage{$number}"];
                $followUps = $data["stage{$number}"][3] ?? [];
                $date = CarbonImmutable::parse(self::REVIEW_DATES[$number])->addHours($index);

                $this->closedReview($course, $stages[$number], $reviewer, $values, $general, $observations, $followUps, $date);
            }
        }

        // Same as the daily task: pending reviews for every stage whose opening date arrived (stage 3).
        $period->reviewStages()->opened()->get()
            ->each(fn (ReviewStage $stage) => app(GenerateStageReviews::class)->handle($stage));
    }

    /**
     * A finished review: ratings, observations, follow-up of the earlier observations and closing.
     * Reviews already closed are left untouched on later runs.
     *
     * @param  list<int>  $values
     * @param  list<array{0: string, 1: int|null, 2: string}>  $observations
     * @param  list<array{0: ObservationStatus, 1: string}>  $followUps
     */
    private function closedReview(Course $course, ReviewStage $stage, User $reviewer, array $values, string $general, array $observations, array $followUps, CarbonImmutable $date): void
    {
        $review = app(OpenReview::class)->handle($course, $stage, $reviewer);

        if ($review->isCompleted()) {
            return;
        }

        $review->items()->orderBy('id')->get()->each(function (ReviewItem $item, int $index) use ($values, $reviewer, $date): void {
            $value = min((float) ($values[$index] ?? $item->maxValue()), $item->maxValue());

            $item->update([
                'manual_value' => $value,
                'final_value' => $value,
                'source' => ReviewItemSource::Manual,
                'comment' => $value < $item->maxValue() ? 'No se encontró el recurso en todas las semanas revisadas.' : null,
                'evaluated_by' => $reviewer->id,
                'evaluated_at' => $date,
            ]);
        });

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

        $this->followUps($review, $reviewer, $followUps, $date);

        $review->update([
            'general_observation' => $general,
            'reviewed_at' => $date,
            'started_at' => $date->subHour(),
        ]);
        $review->recalculateScore();
        $review->update(['status' => ReviewStatus::Completed, 'completed_at' => $date->addHour()]);
    }

    /**
     * Verifies the observations of earlier stages, in creation order, as the reviewer does in the review screen.
     *
     * @param  list<array{0: ObservationStatus, 1: string}>  $followUps
     */
    private function followUps(Review $review, User $reviewer, array $followUps, CarbonImmutable $date): void
    {
        $pending = $review->observationsToVerify()->orderBy('id')->get()->values();

        foreach ($followUps as $index => [$status, $comment]) {
            /** @var Observation|null $observation */
            $observation = $pending->get($index);

            if ($observation === null) {
                continue;
            }

            $followUp = ObservationFollowUp::query()->firstOrNew(['observation_id' => $observation->id, 'review_id' => $review->id]);

            if (! $followUp->exists) {
                $followUp->previous_status = $observation->status;
            }

            $followUp->fill(['new_status' => $status, 'comment' => $comment, 'verified_by' => $reviewer->id])->save();

            $observation->update([
                'status' => $status,
                'resolved_at' => $status === ObservationStatus::Resolved ? $date : null,
                'resolved_in_review_id' => $status === ObservationStatus::Resolved ? $review->id : null,
            ]);
        }
    }

    /**
     * Demo reviewers. Existing accounts (matched by email) keep their name and password.
     *
     * @return list<User>
     */
    private function reviewers(): array
    {
        return array_map(fn (array $data): User => $this->account($data[0], $data[1], Role::Reviewer), [
            ['Jhordy Mondragón Saucedo', 'jmondragons@ucss.edu.pe'],
            ['María Fernanda Quispe Rojas', 'mquispe@ucss.edu.pe'],
        ]);
    }

    /**
     * Campus coordinators: they only consult the indicators and reports of their program at their campus.
     *
     * @param  array<string, Campus>  $campuses
     */
    private function coordinators(array $campuses, Program $systems, Program $informatics): void
    {
        foreach ([
            ['Luis Alberto Paredes Villanueva', 'coord.sistemas.nc@ucss.edu.pe', $campuses['NC'], $systems],
            ['Carmen Rosa Ugaz Benites', 'coord.informatica.lima@ucss.edu.pe', $campuses['LIM'], $informatics],
        ] as [$name, $email, $campus, $program]) {
            $this->account($name, $email, Role::Coordinator)
                ->forceFill(['coordinated_campus_id' => $campus->id, 'coordinated_program_id' => $program->id])
                ->save();
        }
    }

    private function account(string $name, string $email, Role $role): User
    {
        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => $name,
                'password' => config('monitoring.demo_password'),
                'email_verified_at' => now(),
            ]);
        }

        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    /**
     * Demo teachers. Their email is an alias of a mailbox you control, so the reports
     * sent during the demo never reach a real person.
     *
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

        $mailbox = config('monitoring.demo_teacher_mailbox')
            ?: MailSetting::query()->where('is_active', true)->orderBy('id')->value('username');

        return collect($teachers)->map(function (array $data) use ($mailbox): Teacher {
            $alias = Str::lower(Str::ascii(Str::substr($data[1], 0, 1).Str::before($data[2], ' ')));

            return Teacher::updateOrCreate(
                ['document_number' => $data[0]],
                [
                    'first_name' => $data[1],
                    'last_name' => $data[2],
                    'email' => is_string($mailbox) && str_contains($mailbox, '@')
                        ? Str::before($mailbox, '@')."+{$alias}@".Str::after($mailbox, '@')
                        : "{$alias}@example.com",
                    'phone' => '9'.substr($data[0], 0, 8),
                    'is_active' => true,
                ],
            );
        })->all();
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
