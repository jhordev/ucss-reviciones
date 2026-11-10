<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Imports\ImportTeachers;
use App\Exports\MonitoringWorkbook;
use App\Exports\ReportSheet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSpreadsheetRequest;
use App\Http\Requests\Admin\TeacherRequest;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TeacherController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/teachers/index', [
            'teachers' => $this->filteredTeachers($search)
                ->paginate(15)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * Teachers of the current search in Excel.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $rows = $this->filteredTeachers($request->string('search')->trim()->toString())
            ->with('user:id,email')
            ->get()
            ->map(fn (Teacher $teacher): array => [
                $teacher->document_number,
                $teacher->last_name,
                $teacher->first_name,
                $teacher->email,
                $teacher->phone,
                $teacher->is_active ? 'Activo' : 'Inactivo',
                $teacher->courses_count,
                $teacher->user_id !== null ? $teacher->user->email : 'Sin cuenta',
            ])
            ->all();

        return Excel::download(
            new ReportSheet('Docentes', [...array_values(ImportTeachers::COLUMNS), 'Aulas', 'Cuenta en el sistema'], $rows),
            'docentes-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    /**
     * Empty import template with the instructions.
     */
    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new MonitoringWorkbook([
            new ReportSheet('Docentes', array_values(ImportTeachers::COLUMNS), []),
            new ReportSheet('Instrucciones', ['Columna', 'Obligatoria', 'Descripción', 'Ejemplo'], [
                ['DNI*', 'Sí', 'Documento del docente. Si ya está registrado, se actualizan sus datos. Pon la columna en formato Texto para conservar los ceros a la izquierda.', '01234567'],
                ['Apellidos*', 'Sí', 'Apellidos del docente.', 'Huancaruna Pérez'],
                ['Nombres*', 'Sí', 'Nombres del docente.', 'Luis Alberto'],
                ['Correo', 'No', 'Correo institucional; no puede pertenecer a otro docente.', 'lhuancaruna@ucss.edu.pe'],
                ['Teléfono', 'No', 'Teléfono de contacto.', '987654321'],
                ['Estado', 'No', 'Activo o Inactivo. Vacío: activo si es nuevo; sin cambios si ya existe.', 'Activo'],
            ]),
        ]), 'plantilla-importacion-docentes.xlsx');
    }

    /**
     * Register or update teachers from a spreadsheet; nothing is saved if a row has errors.
     */
    public function import(ImportSpreadsheetRequest $request, ImportTeachers $importTeachers): RedirectResponse
    {
        $result = $importTeachers->handle($request->spreadsheet());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Importación completada: {$result['created']} docentes nuevos y {$result['updated']} actualizados."]);

        return back();
    }

    public function create(): Response
    {
        return Inertia::render('admin/teachers/form', ['teacher' => null]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        Teacher::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Docente registrado.']);

        return to_route('admin.teachers.index');
    }

    public function edit(Teacher $teacher): Response
    {
        return Inertia::render('admin/teachers/form', ['teacher' => $teacher]);
    }

    public function update(TeacherRequest $request, Teacher $teacher): RedirectResponse
    {
        $teacher->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Docente actualizado.']);

        return to_route('admin.teachers.index');
    }

    /**
     * @return Builder<Teacher>
     */
    private function filteredTeachers(string $search): Builder
    {
        return Teacher::query()
            ->withCount('courses')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('document_number', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    public function destroy(Teacher $teacher): RedirectResponse
    {
        if ($teacher->courses()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el docente tiene aulas asignadas. Puedes desactivarlo.']);

            return back();
        }

        $teacher->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Docente eliminado.']);

        return to_route('admin.teachers.index');
    }
}
