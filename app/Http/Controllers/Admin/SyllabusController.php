<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Syllabi\UploadSyllabusVersion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyllabusRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class SyllabusController extends Controller
{
    /**
     * Upload a new syllabus version. Previous versions are never overwritten.
     */
    public function store(SyllabusRequest $request, Course $course, UploadSyllabusVersion $upload): RedirectResponse
    {
        $syllabus = $upload->handle(
            $course,
            $request->file('file'),
            $request->validated('notes'),
            $request->user(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $syllabus->version === 1
                ? 'Sílabo cargado.'
                : "Se registró la versión {$syllabus->version} del sílabo. La versión anterior quedó en el historial.",
        ]);

        return to_route('admin.courses.show', $course);
    }
}
