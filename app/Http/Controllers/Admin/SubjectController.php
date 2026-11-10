<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Imports\ImportSubjects;
use App\Exports\MonitoringWorkbook;
use App\Exports\ReportSheet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSpreadsheetRequest;
use App\Http\Requests\Admin\SubjectRequest;
use App\Models\Program;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubjectController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $programId = $request->integer('program_id') ?: null;

        return Inertia::render('admin/subjects/index', [
            'subjects' => $this->filteredSubjects($search, $programId)
                ->paginate(15)
                ->withQueryString(),
            'programs' => Program::query()->orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search, 'program_id' => $programId],
        ]);
    }

    /**
     * Subjects of the current search and program in Excel.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $rows = $this->filteredSubjects($request->string('search')->trim()->toString(), $request->integer('program_id') ?: null)
            ->get()
            ->map(fn (Subject $subject): array => [
                $subject->program->name,
                $subject->code,
                $subject->name,
                $subject->cycle,
                $subject->credits,
                $subject->is_active ? 'Activa' : 'Inactiva',
                $subject->courses_count,
            ])
            ->all();

        return Excel::download(
            new ReportSheet('Asignaturas', [...array_values(ImportSubjects::COLUMNS), 'Aulas'], $rows),
            'asignaturas-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * Empty import template with the instructions and the program codes.
     */
    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new MonitoringWorkbook([
            new ReportSheet('Asignaturas', array_values(ImportSubjects::COLUMNS), []),
            new ReportSheet('Instrucciones', ['Columna', 'Obligatoria', 'Descripción', 'Ejemplo'], [
                ['Programa*', 'Sí', 'Código o nombre del programa de estudios (ver hoja Códigos).', 'IS'],
                ['Código*', 'Sí', 'Código de la asignatura dentro del programa. Si ya existe en el programa, se actualizan sus datos.', 'ALG1'],
                ['Asignatura*', 'Sí', 'Nombre de la asignatura.', 'Algoritmos I'],
                ['Ciclo*', 'Sí', 'Ciclo en que se dicta.', 'III'],
                ['Créditos', 'No', 'Número de créditos (0 a 30).', '4'],
                ['Estado', 'No', 'Activa o Inactiva. Vacío: activa si es nueva; sin cambios si ya existe.', 'Activa'],
            ]),
            new ReportSheet('Códigos', ['Tipo', 'Código', 'Nombre'], Program::query()->orderBy('name')->get(['code', 'name'])
                ->map(fn (Program $program): array => ['Programa', $program->code, $program->name])
                ->all()),
        ]), 'plantilla-importacion-asignaturas.xlsx');
    }

    /**
     * Register or update subjects from a spreadsheet; nothing is saved if a row has errors.
     */
    public function import(ImportSpreadsheetRequest $request, ImportSubjects $importSubjects): RedirectResponse
    {
        $result = $importSubjects->handle($request->spreadsheet());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Importación completada: {$result['created']} asignaturas nuevas y {$result['updated']} actualizadas."]);

        return back();
    }

    /**
     * @return Builder<Subject>
     */
    private function filteredSubjects(string $search, ?int $programId): Builder
    {
        return Subject::query()
            ->with('program:id,name')
            ->withCount('courses')
            ->when($programId !== null, fn (Builder $query) => $query->where('program_id', $programId))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('name');
    }

    public function create(): Response
    {
        return Inertia::render('admin/subjects/form', [
            'subject' => null,
            'programs' => Program::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(SubjectRequest $request): RedirectResponse
    {
        Subject::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Asignatura registrada.']);

        return to_route('admin.subjects.index');
    }

    public function edit(Subject $subject): Response
    {
        return Inertia::render('admin/subjects/form', [
            'subject' => $subject,
            'programs' => Program::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Asignatura actualizada.']);

        return to_route('admin.subjects.index');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->courses()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: la asignatura tiene aulas en algún semestre. Puedes desactivarla.']);

            return back();
        }

        $subject->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Asignatura eliminada.']);

        return to_route('admin.subjects.index');
    }
}
