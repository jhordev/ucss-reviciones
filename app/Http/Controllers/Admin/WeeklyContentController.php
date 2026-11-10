<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WeeklyContentRequest;
use App\Models\Syllabus;
use App\Models\WeeklyContent;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class WeeklyContentController extends Controller
{
    public function store(WeeklyContentRequest $request, Syllabus $syllabus): RedirectResponse
    {
        if ($redirect = $this->rejectIfHistorical($syllabus)) {
            return $redirect;
        }

        $syllabus->weeklyContents()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contenido semanal registrado.']);

        return to_route('admin.courses.show', $syllabus->course_id);
    }

    public function update(WeeklyContentRequest $request, WeeklyContent $weeklyContent): RedirectResponse
    {
        if ($redirect = $this->rejectIfHistorical($weeklyContent->syllabus)) {
            return $redirect;
        }

        $weeklyContent->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contenido semanal actualizado.']);

        return to_route('admin.courses.show', $weeklyContent->syllabus->course_id);
    }

    public function destroy(WeeklyContent $weeklyContent): RedirectResponse
    {
        if ($redirect = $this->rejectIfHistorical($weeklyContent->syllabus)) {
            return $redirect;
        }

        $weeklyContent->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contenido semanal eliminado.']);

        return to_route('admin.courses.show', $weeklyContent->syllabus->course_id);
    }

    /**
     * Previous syllabus versions are part of the history and cannot be edited.
     */
    private function rejectIfHistorical(Syllabus $syllabus): ?RedirectResponse
    {
        if ($syllabus->is_current) {
            return null;
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => 'Solo se puede editar la versión vigente del sílabo.']);

        return back();
    }
}
