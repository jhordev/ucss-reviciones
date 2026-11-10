<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AcademicPeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicPeriodRequest;
use App\Models\AcademicPeriod;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/academic-periods/index', [
            'periods' => AcademicPeriod::query()
                ->withCount(['courses', 'reviewStages'])
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->paginate(15),
            'statuses' => AcademicPeriodStatus::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/academic-periods/form', [
            'period' => null,
            'statuses' => AcademicPeriodStatus::options(),
        ]);
    }

    public function store(AcademicPeriodRequest $request): RedirectResponse
    {
        AcademicPeriod::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Semestre académico registrado.']);

        return to_route('admin.academic-periods.index');
    }

    public function edit(AcademicPeriod $academicPeriod): Response
    {
        return Inertia::render('admin/academic-periods/form', [
            'period' => [
                ...$academicPeriod->only(['id', 'code', 'name', 'total_weeks']),
                'status' => $academicPeriod->status->value,
                'starts_on' => $academicPeriod->starts_on->toDateString(),
                'ends_on' => $academicPeriod->ends_on->toDateString(),
            ],
            'statuses' => AcademicPeriodStatus::options(),
        ]);
    }

    public function update(AcademicPeriodRequest $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $academicPeriod->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Semestre académico actualizado.']);

        return to_route('admin.academic-periods.index');
    }

    public function destroy(AcademicPeriod $academicPeriod): RedirectResponse
    {
        if ($academicPeriod->courses()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede eliminar: el semestre tiene aulas registradas.']);

            return back();
        }

        $academicPeriod->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Semestre académico eliminado.']);

        return to_route('admin.academic-periods.index');
    }
}
