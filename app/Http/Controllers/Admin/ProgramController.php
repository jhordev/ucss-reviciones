<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgramRequest;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/programs/index', [
            'programs' => Program::query()
                ->withCount(['campuses', 'subjects'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")))
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/programs/form', ['program' => null]);
    }

    public function store(ProgramRequest $request): RedirectResponse
    {
        Program::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Programa de estudios registrado.']);

        return to_route('admin.programs.index');
    }

    public function edit(Program $program): Response
    {
        return Inertia::render('admin/programs/form', ['program' => $program]);
    }

    public function update(ProgramRequest $request, Program $program): RedirectResponse
    {
        $program->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Programa de estudios actualizado.']);

        return to_route('admin.programs.index');
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->subjects()->exists() || $program->campuses()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el programa tiene sedes o asignaturas asociadas. Puedes desactivarlo.']);

            return back();
        }

        $program->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Programa de estudios eliminado.']);

        return to_route('admin.programs.index');
    }
}
