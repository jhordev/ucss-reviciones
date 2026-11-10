<?php

namespace App\Actions\Imports;

use App\Models\Program;
use App\Models\Subject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Registers subjects from a spreadsheet, identified by program and code.
 *
 * Every row is checked before saving anything. An existing subject is updated
 * and empty optional cells keep their current values.
 */
class ImportSubjects
{
    /**
     * Template columns: key => heading. Required ones end with "*".
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'program' => 'Programa*',
        'code' => 'Código*',
        'name' => 'Asignatura*',
        'cycle' => 'Ciclo*',
        'credits' => 'Créditos',
        'status' => 'Estado',
    ];

    /**
     * @var array<string, string>
     */
    private const ALIASES = [
        'programa de estudios' => 'program',
        'codigo asignatura' => 'code',
        'codigo de asignatura' => 'code',
        'nombre' => 'name',
        'nombre de la asignatura' => 'name',
    ];

    public function __construct(private SpreadsheetReader $reader) {}

    /**
     * @return array{created: int, updated: int}
     *
     * @throws ValidationException
     */
    public function handle(UploadedFile $file): array
    {
        $rows = $this->reader->rows($file, self::COLUMNS, self::ALIASES);
        $programs = $this->reader->keyByCodeAndName(Program::query()->get(['id', 'code', 'name']));
        $errors = [];
        $plans = [];
        $seen = [];

        foreach ($rows as $rowNumber => $row) {
            $problems = [
                ...$this->reader->missingProblems($row, self::COLUMNS),
                ...$this->reader->lengthProblems($row, self::COLUMNS, ['code' => 30, 'name' => 255, 'cycle' => 10]),
            ];

            $program = $row['program'] !== null ? $programs->get(Str::lower($row['program'])) : null;

            if ($row['program'] !== null && $program === null) {
                $problems[] = "el programa «{$row['program']}» no existe";
            }

            if ($row['credits'] !== null && (! ctype_digit($row['credits']) || (int) $row['credits'] > 30)) {
                $problems[] = 'créditos debe ser un número entre 0 y 30';
            }

            if (! $this->reader->isStatus($row['status'])) {
                $problems[] = 'el estado debe ser Activa o Inactiva';
            }

            if ($program !== null && $row['code'] !== null) {
                $key = $program->id.'|'.Str::lower($row['code']);

                if (isset($seen[$key])) {
                    $problems[] = "la asignatura {$row['code']} está repetida en el programa (también en la fila {$seen[$key]})";
                }

                $seen[$key] = $rowNumber;

                $plans[] = ['program_id' => $program->id, 'row' => $row];
            }

            $errors[$rowNumber] = $problems;
        }

        $this->reader->failIfAny($errors);

        return DB::transaction(function () use ($plans): array {
            $result = ['created' => 0, 'updated' => 0];

            foreach ($plans as $plan) {
                $subject = Subject::query()->firstOrNew(['program_id' => $plan['program_id'], 'code' => $plan['row']['code']]);

                $subject->fill(array_filter([
                    'name' => $plan['row']['name'],
                    'cycle' => $plan['row']['cycle'],
                    'credits' => $plan['row']['credits'] !== null ? (int) $plan['row']['credits'] : null,
                    'is_active' => $this->reader->status($plan['row']['status']) ?? ($subject->exists ? null : true),
                ], fn (mixed $value): bool => $value !== null));

                $result[$subject->exists ? 'updated' : 'created']++;
                $subject->save();
            }

            return $result;
        });
    }
}
