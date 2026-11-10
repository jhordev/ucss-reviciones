<?php

namespace App\Actions\Syllabi;

use App\Models\Course;
use App\Models\Syllabus;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Stores a new syllabus version for a course, keeping every previous file.
 *
 * The learning units and weekly contents of the previous current version are
 * copied to the new one so the planning does not have to be typed again.
 */
class UploadSyllabusVersion
{
    public function handle(Course $course, UploadedFile $file, ?string $notes, User $uploader): Syllabus
    {
        $path = $file->store("syllabi/{$course->id}", 'local');

        if ($path === false) {
            throw new \RuntimeException('No se pudo guardar el archivo del sílabo.');
        }

        try {
            return DB::transaction(function () use ($course, $file, $notes, $uploader, $path): Syllabus {
                $previous = $course->syllabi()
                    ->reorder()
                    ->lockForUpdate()
                    ->where('is_current', true)
                    ->with(['learningUnits', 'weeklyContents'])
                    ->first();

                $nextVersion = (int) $course->syllabi()->reorder()->max('version') + 1;

                $course->syllabi()->update(['is_current' => false]);

                $syllabus = $course->syllabi()->create([
                    'version' => $nextVersion,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'notes' => $notes,
                    'is_current' => true,
                    'uploaded_by' => $uploader->id,
                ]);

                if ($previous !== null) {
                    $this->copyPlanning($previous, $syllabus);
                }

                return $syllabus;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
    }

    private function copyPlanning(Syllabus $from, Syllabus $to): void
    {
        $unitMap = [];

        foreach ($from->learningUnits as $unit) {
            $copy = $to->learningUnits()->create(
                $unit->only(['number', 'name', 'learning_outcome', 'start_week', 'end_week']),
            );

            $unitMap[$unit->id] = $copy->id;
        }

        foreach ($from->weeklyContents as $content) {
            $to->weeklyContents()->create([
                ...$content->only(['week_number', 'topic', 'planned_activities', 'expected_resources']),
                'learning_unit_id' => $content->learning_unit_id !== null ? ($unitMap[$content->learning_unit_id] ?? null) : null,
            ]);
        }
    }
}
