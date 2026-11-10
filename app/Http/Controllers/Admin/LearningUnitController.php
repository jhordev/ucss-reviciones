<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LearningUnitRequest;
use App\Models\LearningUnit;
use App\Models\Syllabus;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class LearningUnitController extends Controller
{
    public function store(LearningUnitRequest $request, Syllabus $syllabus): RedirectResponse
    {
        if ($redirect = $this->rejectIfHistorical($syllabus)) {
            return $redirect;
        }

        $syllabus->learningUnits()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unidad didáctica registrada.']);

        return to_route('admin.courses.show', $syllabus->course_id);
    }

    public function update(LearningUnitRequest $request, LearningUnit $learningUnit): RedirectResponse
    {
        if ($redirect = $this->rejectIfHistorical($learningUnit->syllabus)) {
            return $redirect;
        }

        $learningUnit->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unidad didáctica actualizada.']);

        return to_route('admin.courses.show', $learningUnit->syllabus->course_id);
    }

    public function destroy(LearningUnit $learningUnit): RedirectResponse
    {
        if ($redirect = $this->rejectIfHistorical($learningUnit->syllabus)) {
            return $redirect;
        }

        $learningUnit->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Unidad didáctica eliminada.']);

        return to_route('admin.courses.show', $learningUnit->syllabus->course_id);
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
