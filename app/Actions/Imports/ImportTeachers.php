<?php

namespace App\Actions\Imports;

use App\Models\Teacher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Registers teachers from a spreadsheet, identified by their document number.
 *
 * Every row is checked before saving anything. An existing teacher is updated
 * and empty optional cells keep their current values.
 */
class ImportTeachers
{
    /**
     * Template columns: key => heading. Required ones end with "*".
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'document_number' => 'DNI*',
        'last_name' => 'Apellidos*',
        'first_name' => 'Nombres*',
        'email' => 'Correo',
        'phone' => 'Teléfono',
        'status' => 'Estado',
    ];

    /**
     * @var array<string, string>
     */
    private const ALIASES = [
        'documento' => 'document_number',
        'dni docente' => 'document_number',
        'numero de documento' => 'document_number',
        'apellidos docente' => 'last_name',
        'nombres docente' => 'first_name',
        'correo docente' => 'email',
        'correo electronico' => 'email',
        'celular' => 'phone',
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
        $errors = [];
        $documents = [];
        $emails = [];

        foreach ($rows as $rowNumber => $row) {
            $problems = [
                ...$this->reader->missingProblems($row, self::COLUMNS),
                ...$this->reader->lengthProblems($row, self::COLUMNS, ['document_number' => 20, 'last_name' => 255, 'first_name' => 255, 'email' => 255, 'phone' => 30]),
            ];

            if ($row['document_number'] !== null) {
                if (isset($documents[$row['document_number']])) {
                    $problems[] = "el DNI {$row['document_number']} está repetido (también en la fila {$documents[$row['document_number']]})";
                }

                $documents[$row['document_number']] = $rowNumber;
            }

            if ($row['email'] !== null) {
                $email = Str::lower($row['email']);

                if (filter_var($row['email'], FILTER_VALIDATE_EMAIL) === false) {
                    $problems[] = 'el correo no es válido';
                } elseif (isset($emails[$email])) {
                    $problems[] = "el correo está repetido (también en la fila {$emails[$email]})";
                } elseif (Teacher::query()->where('email', $row['email'])->where('document_number', '!=', (string) $row['document_number'])->exists()) {
                    $problems[] = "el correo {$row['email']} ya pertenece a otro docente";
                }

                $emails[$email] = $rowNumber;
            }

            if (! $this->reader->isStatus($row['status'])) {
                $problems[] = 'el estado debe ser Activo o Inactivo';
            }

            $errors[$rowNumber] = $problems;
        }

        $this->reader->failIfAny($errors);

        return DB::transaction(function () use ($rows): array {
            $result = ['created' => 0, 'updated' => 0];

            foreach ($rows as $row) {
                $teacher = Teacher::query()->firstOrNew(['document_number' => $row['document_number']]);

                $teacher->fill(array_filter([
                    'last_name' => $row['last_name'],
                    'first_name' => $row['first_name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'is_active' => $this->reader->status($row['status']) ?? ($teacher->exists ? null : true),
                ], fn (mixed $value): bool => $value !== null));

                $result[$teacher->exists ? 'updated' : 'created']++;
                $teacher->save();
            }

            return $result;
        });
    }
}
