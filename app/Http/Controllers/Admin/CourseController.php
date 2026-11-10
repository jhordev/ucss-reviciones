<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Imports\ImportCourses;
use App\Exports\MonitoringWorkbook;
use App\Exports\ReportSheet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Http\Requests\Admin\ImportSpreadsheetRequest;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Program;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        [$query, $filters] = $this->filteredCourses($request);

        return Inertia::render('admin/courses/index', [
            'courses' => $query
                ->with([
                    'subject:id,code,name,cycle',
                    'campus:id,name',
                    'program:id,name',
                    'teacher:id,first_name,last_name',
                    'campus.reviewers:id,name',
                ])
                ->paginate(15)
                ->withQueryString(),
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code']),
            'campuses' => Campus::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    /**
     * Courses of the current filters in the import template layout, so the file can be edited and imported again.
     */
    public function export(Request $request): BinaryFileResponse
    {
        [$query, $filters] = $this->filteredCourses($request);

        $rows = $query
            ->with([
                'academicPeriod:id,code',
                'campus:id,code,name',
                'campus.reviewers:id,name',
                'program:id,code,name',
                'subject:id,code,name,cycle,credits',
                'teacher:id,document_number,first_name,last_name,email',
            ])
            ->get()
            ->map(fn (Course $course): array => [
                $course->academicPeriod->code,
                $course->campus->code,
                $course->program->code,
                $course->subject->code,
                $course->subject->name,
                $course->subject->cycle,
                $course->subject->credits,
                $course->section,
                $course->teacher?->document_number,
                $course->teacher?->last_name,
                $course->teacher?->first_name,
                $course->teacher?->email,
                $course->enrolled_students,
                $course->moodle_course_id,
                $course->moodle_url,
                $course->campus->reviewers->pluck('name')->join(', '),
            ])
            ->all();

        $period = AcademicPeriod::query()->whereKey($filters['academic_period_id'])->value('code') ?? 'todos';

        return Excel::download(
            new ReportSheet('Aulas', [...array_values(ImportCourses::COLUMNS), 'Revisores de la sede'], $rows),
            Str::slug("aulas digitales {$period} ".now()->format('Y-m-d')).'.xlsx',
        );
    }

    /**
     * Empty import template with the instructions and the codes of the catalogs.
     */
    public function importTemplate(): BinaryFileResponse
    {
        $instructions = [
            ['Semestre*', 'Sí', 'Código del semestre registrado.', '2026-II'],
            ['Sede*', 'Sí', 'Código o nombre de la sede.', 'NC'],
            ['Programa*', 'Sí', 'Código o nombre del programa; debe dictarse en la sede.', 'IS'],
            ['Código asignatura*', 'Sí', 'Código de la asignatura dentro del programa.', 'ALG1'],
            ['Asignatura', 'Solo si es nueva', 'Nombre de la asignatura. Si el código no existe en el programa, se registra con este nombre.', 'Algoritmos I'],
            ['Ciclo', 'Solo si es nueva', 'Ciclo de la asignatura nueva.', 'III'],
            ['Créditos', 'No', 'Créditos de la asignatura nueva.', '4'],
            ['Sección*', 'Sí', 'Sección del aula. Semestre + asignatura + sede + sección identifican el aula: si ya existe, se actualiza.', '386C'],
            ['DNI docente', 'No', 'Documento del docente. Si no existe, se registra con sus apellidos, nombres y correo.', '41234567'],
            ['Apellidos docente', 'Solo si es nuevo', 'Apellidos del docente nuevo.', 'Huancaruna Pérez'],
            ['Nombres docente', 'Solo si es nuevo', 'Nombres del docente nuevo.', 'Luis Alberto'],
            ['Correo docente', 'No', 'Correo del docente nuevo.', 'lhuancaruna@ucss.edu.pe'],
            ['Matriculados', 'No', 'Total de estudiantes matriculados (0 si se deja vacío en un aula nueva).', '29'],
            ['ID Moodle', 'No', 'ID del curso en el Aula Digital.', '4321'],
            ['Enlace del aula', 'No', 'Enlace del curso en el Aula Digital.', 'https://auladigital.ucss.edu.pe/course/view.php?id=4321'],
        ];

        $catalogs = [
            ...AcademicPeriod::query()->orderByDesc('starts_on')->get(['code', 'name'])
                ->map(fn (AcademicPeriod $period): array => ['Semestre', $period->code, $period->name, null]),
            ...Campus::query()->with('programs:id,code')->orderBy('name')->get(['id', 'code', 'name'])
                ->map(fn (Campus $campus): array => ['Sede', $campus->code, $campus->name, 'Programas: '.$campus->programs->pluck('code')->join(', ')]),
            ...Program::query()->orderBy('name')->get(['code', 'name'])
                ->map(fn (Program $program): array => ['Programa', $program->code, $program->name, null]),
        ];

        return Excel::download(new MonitoringWorkbook([
            new ReportSheet('Aulas', array_values(ImportCourses::COLUMNS), []),
            new ReportSheet('Instrucciones', ['Columna', 'Obligatoria', 'Descripción', 'Ejemplo'], $instructions),
            new ReportSheet('Códigos', ['Tipo', 'Código', 'Nombre', 'Detalle'], $catalogs),
        ]), 'plantilla-importacion-aulas.xlsx');
    }

    /**
     * Register or update classrooms from a spreadsheet; nothing is saved if a row has errors.
     */
    public function import(ImportSpreadsheetRequest $request, ImportCourses $importCourses): RedirectResponse
    {
        $result = $importCourses->handle($request->spreadsheet());

        $message = "Importación completada: {$result['created']} aulas nuevas y {$result['updated']} actualizadas";
        $message .= $result['subjects'] > 0 ? ", {$result['subjects']} asignaturas registradas" : '';
        $message .= $result['teachers'] > 0 ? ", {$result['teachers']} docentes registrados" : '';

        Inertia::flash('toast', ['type' => 'success', 'message' => $message.'.']);

        return back();
    }

    public function create(): Response
    {
        return Inertia::render('admin/courses/form', [
            'course' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = Course::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aula digital registrada. Ahora carga su sílabo.']);

        return to_route('admin.courses.show', $course);
    }

    /**
     * Course detail with its syllabus versions and academic planning.
     */
    public function show(Course $course): Response
    {
        $course->load([
            'academicPeriod:id,code,name,total_weeks',
            'subject:id,code,name,cycle',
            'campus:id,name',
            'program:id,name',
            'teacher:id,first_name,last_name,email',
            'campus.reviewers:id,name,email',
        ]);

        $syllabi = $course->syllabi()->with('uploader:id,name')->get();

        $current = $syllabi->firstWhere('is_current', true);
        $current?->load(['learningUnits', 'weeklyContents.learningUnit:id,number,name']);

        return Inertia::render('admin/courses/show', [
            'course' => $course,
            'syllabi' => $syllabi->map(fn (Syllabus $syllabus): array => [
                'id' => $syllabus->id,
                'version' => $syllabus->version,
                'original_name' => $syllabus->original_name,
                'notes' => $syllabus->notes,
                'is_current' => $syllabus->is_current,
                'uploaded_by' => $syllabus->uploader?->name,
                'created_at' => $syllabus->created_at?->toIso8601String(),
            ]),
            'currentSyllabus' => $current === null ? null : [
                'id' => $current->id,
                'version' => $current->version,
                'learning_units' => $current->learningUnits,
                'weekly_contents' => $current->weeklyContents,
            ],
            'uploadRules' => [
                'extensions' => config('monitoring.uploads.syllabus_mimes'),
                'max_kilobytes' => config('monitoring.uploads.max_kilobytes'),
            ],
        ]);
    }

    public function edit(Course $course): Response
    {
        return Inertia::render('admin/courses/form', [
            'course' => $course,
            ...$this->formOptions(),
        ]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aula digital actualizada.']);

        return to_route('admin.courses.show', $course);
    }

    public function destroy(Course $course): RedirectResponse
    {
        if ($course->reviews()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el aula ya tiene revisiones registradas.']);

            return back();
        }

        $course->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aula digital eliminada.']);

        return to_route('admin.courses.index', ['academic_period_id' => $course->academic_period_id]);
    }

    /**
     * Courses filtered like the list: period (latest by default), campus and search.
     *
     * @return array{0: Builder<Course>, 1: array{search: string, academic_period_id: int|null, campus_id: int|null}}
     */
    private function filteredCourses(Request $request): array
    {
        $search = $request->string('search')->trim()->toString();
        $periodId = $request->integer('academic_period_id') ?: AcademicPeriod::query()->latest('starts_on')->value('id');
        $campusId = $request->integer('campus_id') ?: null;

        $query = Course::query()
            ->when($periodId !== null, fn (Builder $query) => $query->where('academic_period_id', $periodId))
            ->when($campusId !== null, fn (Builder $query) => $query->where('campus_id', $campusId))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('section', 'like', "%{$search}%")
                ->orWhereHas('subject', fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                ->orWhereHas('teacher', fn (Builder $query) => $query->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"))))
            ->orderBy(Subject::select('name')->whereColumn('subjects.id', 'courses.subject_id'))
            ->orderBy('section');

        return [$query, ['search' => $search, 'academic_period_id' => $periodId, 'campus_id' => $campusId]];
    }

    /**
     * Catalogs needed by the course form.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'periods' => AcademicPeriod::query()->orderByDesc('starts_on')->get(['id', 'code', 'name']),
            'campuses' => Campus::query()
                ->with('programs:id')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Campus $campus): array => [
                    'id' => $campus->id,
                    'name' => $campus->name,
                    'program_ids' => $campus->programs->pluck('id'),
                ]),
            'programs' => Program::query()->orderBy('name')->get(['id', 'name']),
            'subjects' => Subject::query()->active()->orderBy('name')->get(['id', 'program_id', 'code', 'name', 'cycle']),
            'teachers' => Teacher::query()->where('is_active', true)->orderBy('last_name')->get(['id', 'first_name', 'last_name']),
        ];
    }
}
