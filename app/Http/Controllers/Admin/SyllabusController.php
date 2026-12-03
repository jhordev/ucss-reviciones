<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Syllabi\ReadSyllabusPlanning;
use App\Actions\Syllabi\UploadSyllabusVersion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyllabusRequest;
use App\Models\Course;
use App\Models\Syllabus;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use RuntimeException;

class SyllabusController extends Controller
{
    /**
     * Upload a new syllabus version. Previous versions are never overwritten.
     */
    public function store(SyllabusRequest $request, Course $course, UploadSyllabusVersion $upload, ReadSyllabusPlanning $readPlanning): RedirectResponse
    {
        $syllabus = $upload->handle(
            $course,
            $request->file('file'),
            $request->validated('notes'),
            $request->user(),
        );

        $message = $syllabus->version === 1
            ? 'Sílabo cargado.'
            : "Se registró la versión {$syllabus->version} del sílabo. La versión anterior quedó en el historial.";

        try {
            $read = $readPlanning->handle($syllabus);
            Inertia::flash('toast', ['type' => 'success', 'message' => "{$message} Se leyeron {$read['units']} unidades y {$read['weeks']} semanas; revísalas abajo."]);
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => "{$message} No se pudo leer la planificación: {$exception->getMessage()}"]);
        }

        return to_route('admin.courses.show', $course);
    }

    /**
     * Reads again the units and weeks from the PDF, replacing what was typed by hand.
     */
    public function readPlanning(Syllabus $syllabus, ReadSyllabusPlanning $readPlanning): RedirectResponse
    {
        try {
            $read = $readPlanning->handle($syllabus);
            Inertia::flash('toast', ['type' => 'success', 'message' => "Se leyeron {$read['units']} unidades y {$read['weeks']} semanas del sílabo."]);
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);
        }

        return to_route('admin.courses.show', $syllabus->course_id);
    }
}
