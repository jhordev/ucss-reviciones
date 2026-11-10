<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Syllabus;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SyllabusDownloadController extends Controller
{
    /**
     * Download a syllabus file stored on the private disk.
     */
    public function __invoke(Course $course, Syllabus $syllabus): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($syllabus->file_path), 404, 'El archivo del sílabo no está disponible.');

        return Storage::disk('local')->download($syllabus->file_path, $syllabus->original_name);
    }
}
