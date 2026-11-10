<?php

namespace App\Actions\Imports;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Reads the first sheet of an import template: finds the header row by the
 * column names (accents, case and "*" do not matter), returns the non-empty
 * rows by their Excel row number and reports row errors in one message.
 */
class SpreadsheetReader
{
    /**
     * Rows with errors reported at most, so the message stays readable.
     */
    private const MAX_REPORTED_ROWS = 50;

    /**
     * @param  array<string, string>  $columns  Key => template heading (required ones end with "*").
     * @param  array<string, string>  $aliases  Other accepted headings (normalized) => key.
     * @return array<int, array<string, string|null>> Cell text by column key, keyed by Excel row number.
     *
     * @throws ValidationException
     */
    public function rows(UploadedFile $file, array $columns, array $aliases = []): array
    {
        $sheet = Excel::toArray(new class implements Import {}, $file)[0] ?? [];
        $required = array_keys(array_filter($columns, fn (string $heading): bool => str_ends_with($heading, '*')));

        [$headerIndex, $positions] = $this->locateHeader($sheet, $columns, $aliases, $required);

        $missing = array_diff($required, $positions);

        if ($missing !== []) {
            throw ValidationException::withMessages(['file' => 'Faltan las columnas: '
                .collect($missing)->map(fn (string $key): string => rtrim($columns[$key], '*'))->join(', ')
                .'. Usa la plantilla de importación.']);
        }

        $rows = [];

        foreach (array_slice($sheet, $headerIndex + 1, null, true) as $index => $cells) {
            $row = array_fill_keys(array_keys($columns), null);

            foreach ($positions as $position => $key) {
                $row[$key] = $this->text($cells[$position] ?? null);
            }

            if (array_filter($row, fn (?string $value): bool => $value !== null) !== []) {
                $rows[$index + 1] = $row;
            }
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'El archivo no tiene filas con datos.']);
        }

        return $rows;
    }

    /**
     * Stop the import listing the problems of each row; nothing has been saved.
     *
     * @param  array<int, list<string>>  $problems  Problems by Excel row number.
     *
     * @throws ValidationException
     */
    public function failIfAny(array $problems): void
    {
        $problems = array_filter($problems);

        if ($problems === []) {
            return;
        }

        $messages = [];

        foreach (array_slice($problems, 0, self::MAX_REPORTED_ROWS, true) as $rowNumber => $rowProblems) {
            $messages["fila_{$rowNumber}"] = "Fila {$rowNumber}: ".implode('; ', $rowProblems).'.';
        }

        $total = count($problems);
        $messages['file'] = $total === 1
            ? 'No se importó nada: corrige la fila con error y vuelve a subir el archivo.'
            : "No se importó nada: corrige las {$total} filas con error y vuelve a subir el archivo.";

        throw ValidationException::withMessages($messages);
    }

    /**
     * "Activo/Activa/Sí/1" => true, "Inactivo/Inactiva/No/0" => false, empty => null.
     * Any other text is not a status ({@see isStatus()}).
     */
    public function status(?string $value): ?bool
    {
        return match ($this->normalize((string) $value)) {
            'activo', 'activa', 'si', '1', 'true' => true,
            'inactivo', 'inactiva', 'no', '0', 'false' => false,
            default => null,
        };
    }

    public function isStatus(?string $value): bool
    {
        return $value === null || $this->status($value) !== null;
    }

    /**
     * Index records by lowercase code and by lowercase name, to accept either in a cell.
     *
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $records
     * @return Collection<string, TModel>
     */
    public function keyByCodeAndName(Collection $records): Collection
    {
        return $records->keyBy(fn (Model $record): string => Str::lower((string) $record->getAttribute('code')))
            ->union($records->keyBy(fn (Model $record): string => Str::lower((string) $record->getAttribute('name'))));
    }

    /**
     * Problem when a cell is longer than the column allows.
     *
     * @param  array<string, string|null>  $row
     * @param  array<string, string>  $columns
     * @param  array<string, int>  $limits  Column key => max characters.
     * @return list<string>
     */
    public function lengthProblems(array $row, array $columns, array $limits): array
    {
        $problems = [];

        foreach ($limits as $key => $max) {
            if ($row[$key] !== null && mb_strlen($row[$key]) > $max) {
                $problems[] = Str::lower(rtrim($columns[$key], '*'))." admite hasta {$max} caracteres";
            }
        }

        return $problems;
    }

    /**
     * Problems of the required cells that are empty.
     *
     * @param  array<string, string|null>  $row
     * @param  array<string, string>  $columns
     * @return list<string>
     */
    public function missingProblems(array $row, array $columns): array
    {
        $problems = [];

        foreach ($columns as $key => $heading) {
            if (str_ends_with($heading, '*') && $row[$key] === null) {
                $problems[] = 'falta '.Str::lower(rtrim($heading, '*'));
            }
        }

        return $problems;
    }

    /**
     * First row that names most of the required columns: its index and the key of each position.
     *
     * @param  array<int, array<int, mixed>>  $sheet
     * @param  array<string, string>  $columns
     * @param  array<string, string>  $aliases
     * @param  list<string>  $required
     * @return array{0: int, 1: array<int, string>}
     */
    private function locateHeader(array $sheet, array $columns, array $aliases, array $required): array
    {
        $headings = array_flip(array_map(fn (string $heading): string => $this->normalize($heading), $columns));
        $minimum = max(1, (int) ceil(count($required) / 2));

        foreach (array_slice($sheet, 0, 10, true) as $index => $cells) {
            $positions = [];

            foreach ($cells as $position => $heading) {
                $normalized = $this->normalize((string) $heading);
                $key = $headings[$normalized] ?? $aliases[$normalized] ?? null;

                if ($key !== null && ! in_array($key, $positions, true)) {
                    $positions[$position] = $key;
                }
            }

            if (count(array_intersect($required, $positions)) >= $minimum) {
                return [$index, $positions];
            }
        }

        throw ValidationException::withMessages(['file' => 'No se encontró la fila de encabezados. Usa la plantilla de importación.']);
    }

    private function normalize(string $text): string
    {
        return Str::of($text)->ascii()->lower()->replaceMatches('/[^a-z0-9 ]+/', ' ')->squish()->toString();
    }

    /**
     * Cell value as trimmed text; whole numbers lose the ".0" Excel adds.
     */
    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
