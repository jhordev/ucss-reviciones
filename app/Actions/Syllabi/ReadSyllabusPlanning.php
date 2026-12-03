<?php

namespace App\Actions\Syllabi;

use App\Models\Syllabus;
use App\Support\Syllabi\OfficialSyllabusParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fills the learning units and weekly contents of a syllabus version from its PDF in the
 * official format (FA-FOR-01), replacing the planning that version had.
 *
 * Laboratories and exams of each week go to "expected resources", which is what the
 * reviewer has to find in the digital classroom that week.
 */
class ReadSyllabusPlanning
{
    public function __construct(private OfficialSyllabusParser $parser) {}

    /**
     * @return array{units: int, weeks: int}
     *
     * @throws RuntimeException when the file cannot be read or is not in the official format
     */
    public function handle(Syllabus $syllabus): array
    {
        if (! str_ends_with(Str::lower($syllabus->file_path), '.pdf')) {
            throw new RuntimeException('Solo se puede leer la planificación de sílabos en PDF.');
        }

        $result = Process::timeout(60)->run(['pdftotext', '-bbox-layout', Storage::disk('local')->path($syllabus->file_path), '-']);

        if ($result->failed()) {
            throw new RuntimeException(str_contains($result->errorOutput(), 'not found') || $result->exitCode() === 127
                ? 'El servidor no tiene instalado pdftotext (paquete poppler-utils).'
                : 'No se pudo leer el PDF del sílabo.');
        }

        $planning = $this->parser->parse($result->output());

        if ($planning['units'] === [] || $planning['weeks'] === []) {
            throw new RuntimeException('No se encontraron unidades ni semanas: el sílabo no tiene el formato oficial FA-FOR-01 o es un documento escaneado.');
        }

        $totalWeeks = $syllabus->course->academicPeriod->total_weeks;

        return DB::transaction(function () use ($syllabus, $planning, $totalWeeks): array {
            $syllabus->weeklyContents()->delete();
            $syllabus->learningUnits()->delete();

            $unitIds = [];
            $nextStart = 1;

            foreach ($planning['units'] as $unit) {
                $weeks = array_column(array_filter($planning['weeks'], fn (array $week): bool => $week['unit'] === $unit['number']), 'week');
                $start = $weeks === [] ? $nextStart : min($weeks);
                $end = $weeks === [] ? $start + max(($unit['weeks'] ?? 1) - 1, 0) : max($weeks);
                $nextStart = $end + 1;

                if ($start > $totalWeeks) {
                    continue;
                }

                $unitIds[$unit['number']] = $syllabus->learningUnits()->create([
                    'number' => $unit['number'],
                    'name' => Str::limit($unit['name'], 250),
                    'learning_outcome' => $unit['learning_outcome'] ?: null,
                    'start_week' => $start,
                    'end_week' => min($end, $totalWeeks),
                ])->id;
            }

            $saved = 0;

            foreach ($planning['weeks'] as $week) {
                if ($week['week'] < 1 || $week['week'] > $totalWeeks || $syllabus->weeklyContents()->where('week_number', $week['week'])->exists()) {
                    continue;
                }

                [$resources, $contents] = collect($week['contents'])
                    ->partition(fn (string $item): bool => (bool) preg_match('/^(laboratorio|evaluaci[óo]n\s+(parcial|final|continua)|examen|pr[áa]ctica calificada)\b/iu', $item));

                $activities = collect($contents)->map(fn (string $item): string => "• {$item}")->implode("\n");
                $achievements = array_filter([
                    $week['procedural'] !== '' ? "Procedimental: {$week['procedural']}" : null,
                    $week['attitudinal'] !== '' ? "Actitudinal: {$week['attitudinal']}" : null,
                ]);

                if ($achievements !== []) {
                    $activities .= "\n\n".implode("\n", $achievements);
                }

                $syllabus->weeklyContents()->create([
                    'week_number' => $week['week'],
                    'learning_unit_id' => $week['unit'] !== null ? ($unitIds[$week['unit']] ?? null) : null,
                    'topic' => Str::limit($week['topic'] !== '' ? $week['topic'] : "Semana {$week['label']}", 250),
                    'planned_activities' => trim($activities) ?: null,
                    'expected_resources' => collect($resources)->merge($week['evaluations'])->implode("\n") ?: null,
                ]);

                $saved++;
            }

            return ['units' => count($unitIds), 'weeks' => $saved];
        });
    }
}
