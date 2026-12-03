<?php

namespace App\Support\Syllabi;

use DOMDocument;
use DOMElement;

/**
 * Reads the planning of a syllabus in the official UCSS format (form FA-FOR-01):
 * "PRIMERA UNIDAD: …", "RESULTADOS DE APRENDIZAJE n", "Duración: n semanas" and a weekly
 * table with the columns SEM · Conceptuales · Procedimentales · Actitudinales, where the
 * partial and final exams appear as rows such as "EXAMEN PARCIAL 1 … 10%".
 *
 * It works on the word positions given by `pdftotext -bbox-layout`, so the table columns
 * are told apart by where the words are on the page, not by the order of the text.
 *
 * @phpstan-type Word array{x: float, xMax: float, y: float, text: string}
 * @phpstan-type Line array{x: float, y: float, text: string}
 * @phpstan-type Week array{week: int, label: string, unit: int|null, topic: string, contents: list<string>, procedural: string, attitudinal: string, evaluations: list<string>}
 * @phpstan-type Unit array{number: int, name: string, learning_outcome: string, weeks: int|null}
 * @phpstan-type Planning array{units: list<Unit>, weeks: list<Week>, evaluations: list<array{name: string, percentage: int, week: int|null}>}
 */
class OfficialSyllabusParser
{
    private const ORDINALS = [
        'PRIMERA' => 1, 'SEGUNDA' => 2, 'TERCERA' => 3, 'CUARTA' => 4, 'QUINTA' => 5,
        'SEXTA' => 6, 'SÉPTIMA' => 7, 'SEPTIMA' => 7, 'OCTAVA' => 8, 'NOVENA' => 9, 'DÉCIMA' => 10, 'DECIMA' => 10,
    ];

    /** Page header of every page ("Formulario FA-FOR-01 · SÍLABO · Versión n") ends above this line. */
    private const PAGE_HEADER_BOTTOM = 75.0;

    /** Vertical distance between two lines of the same item; a bigger gap starts a new item. */
    private const ITEM_GAP = 14.5;

    /**
     * @return Planning
     */
    public function parse(string $bboxXhtml): array
    {
        $lines = [];
        $columns = null;
        $offset = 0.0;

        foreach ($this->pages($bboxXhtml) as [$words, $height]) {
            foreach ($this->rows($words) as $row) {
                $lines[] = ['words' => $row, 'y' => $row[0]['y'] + $offset];
            }

            $offset += $height;
        }

        /** @var list<Unit> $units */
        $units = [];
        $weeks = [];
        $evaluations = [];
        /** @var Unit|null $unit */
        $unit = null;
        $week = null;
        $mode = null;
        $lastY = [];

        foreach ($lines as $line) {
            $words = $line['words'];
            $text = $this->join($words);
            $first = $words[0];

            if (preg_match('/^(PRIMERA|SEGUNDA|TERCERA|CUARTA|QUINTA|SEXTA|S[ÉE]PTIMA|OCTAVA|NOVENA|D[ÉE]CIMA)\s+UNIDAD\s*:\s*(.*)$/u', $text, $match)) {
                $this->closeWeek($weeks, $week);
                if ($unit !== null) {
                    $units[] = $unit;
                }

                $unit = ['number' => self::ORDINALS[$match[1]], 'name' => trim($match[2]), 'learning_outcome' => '', 'weeks' => null];
                $mode = 'unit-name';

                continue;
            }

            if (preg_match('/^V\.\s+METODOLOG/u', $text)) {
                $this->closeWeek($weeks, $week);
                $mode = 'end';

                continue;
            }

            if ($mode === 'end' || ($unit === null && $mode === null)) {
                continue;
            }

            if (preg_match('/^RESULTADOS?\s+DE\s+APRENDIZAJE/u', $text)) {
                $mode = 'outcome';

                continue;
            }

            if ($unit !== null && preg_match('/^Duraci[óo]n\s*:\s*(\d+)/u', $text, $match)) {
                $unit['weeks'] = (int) $match[1];
                $mode = null;

                continue;
            }

            if ($mode === 'unit-name' && $unit !== null) {
                $unit['name'] = trim($unit['name'].' '.$text);

                continue;
            }

            if ($mode === 'outcome' && $unit !== null) {
                $unit['learning_outcome'] = trim($unit['learning_outcome'].' '.$text);

                continue;
            }

            if ($text === 'Conocimientos:') {
                continue;
            }

            // Table header, repeated on every page: its words give the column limits.
            if ($first['text'] === 'SEM') {
                $columns = $this->columns($words);

                continue;
            }

            if ($columns === null || preg_match('/^Conceptuales\s+Procedimentales/u', $text)) {
                continue;
            }

            // Exam rows span the table: "EXAMEN PARCIAL 1   10%".
            if (preg_match('/(EXAMEN\s+(?:PARCIAL\s*\d+|FINAL)|EVALUACI[ÓO]N\s+(?:PARCIAL\s*\d+|FINAL))\s*(\d+)\s*%/iu', $text, $match)) {
                $label = mb_strtoupper(preg_replace('/\s+/', ' ', $match[1]) ?? $match[1]);

                if ($first['x'] < $columns['topic'] && preg_match('/^(\d{1,2})(?:\s*\/\s*(\d{1,2}))?$/', $first['text'], $number)) {
                    $this->closeWeek($weeks, $week);
                    // The final exam weeks come after the last unit.
                    $week = $this->newWeek((int) $number[1], $first['text'], null);
                    $week['topic'] = mb_convert_case(mb_strtolower($label), MB_CASE_TITLE);
                }

                $evaluations[] = ['name' => $label, 'percentage' => (int) $match[2], 'week' => $week['week'] ?? null];

                if ($week !== null) {
                    $week['evaluations'][] = "{$label} ({$match[2]}%)";
                }

                continue;
            }

            // A number in the SEM column starts a new week.
            if ($first['x'] < $columns['topic'] && preg_match('/^(\d{1,2})(?:\/(\d{1,2}))?$/', $first['text'], $number)) {
                $this->closeWeek($weeks, $week);
                $week = $this->newWeek((int) $number[1], $first['text'], $unit['number'] ?? null);
                $words = array_slice($words, 1);
                $lastY = [];
            }

            if ($week === null || $words === []) {
                continue;
            }

            foreach ($this->splitColumns($words, $columns) as $column => $columnWords) {
                $piece = $this->join($columnWords);
                $gap = isset($lastY[$column]) ? $line['y'] - $lastY[$column] : INF;
                $lastY[$column] = $line['y'];

                if ($column === 'topic') {
                    // The title of the week is aligned to the left of the cell; its items are indented.
                    $isItem = $columnWords[0]['x'] > $columns['topic'] + 12;

                    if (! $isItem && $week['contents'] === []) {
                        $week['topic'] = trim($week['topic'].' '.$piece);
                    } elseif ($week['contents'] === [] || $gap > self::ITEM_GAP) {
                        $week['contents'][] = $piece;
                    } else {
                        $week['contents'][array_key_last($week['contents'])] .= ' '.$piece;
                    }

                    continue;
                }

                $week[$column] = trim($week[$column].' '.$piece);
            }
        }

        $this->closeWeek($weeks, $week);

        if ($unit !== null) {
            $units[] = $unit;
        }

        return [
            'units' => $units,
            'weeks' => $weeks,
            'evaluations' => $evaluations,
        ];
    }

    /**
     * @return Week
     */
    private function newWeek(int $number, string $label, ?int $unit): array
    {
        return ['week' => $number, 'label' => $label, 'unit' => $unit, 'topic' => '', 'contents' => [], 'procedural' => '', 'attitudinal' => '', 'evaluations' => []];
    }

    /**
     * @param  list<Week>  $weeks
     * @param  Week|null  $week
     *
     * @param-out null $week
     */
    private function closeWeek(array &$weeks, ?array &$week): void
    {
        if ($week !== null) {
            $weeks[] = [
                ...$week,
                'contents' => array_map(fn (string $item): string => $this->tidy($item), $week['contents']),
                'topic' => rtrim($this->tidy($week['topic']), '.'),
                'procedural' => $this->tidy($week['procedural']),
                'attitudinal' => $this->tidy($week['attitudinal']),
            ];
        }

        $week = null;
    }

    /**
     * Column limits from the header words "SEM Conocimientos Conocimientos Conocimientos":
     * the cells are centered on their header, so each limit is halfway between two headers.
     *
     * @param  list<Word>  $words
     * @return array{topic: float, procedural: float, attitudinal: float}
     */
    private function columns(array $words): array
    {
        $headers = array_values(array_filter($words, fn (array $word): bool => $word['text'] === 'Conocimientos'));

        if (count($headers) < 3) {
            return ['topic' => $words[0]['xMax'], 'procedural' => 232.0, 'attitudinal' => 384.0];
        }

        return [
            'topic' => $words[0]['xMax'] + 4,
            'procedural' => ($headers[0]['xMax'] + $headers[1]['x']) / 2,
            'attitudinal' => ($headers[1]['xMax'] + $headers[2]['x']) / 2,
        ];
    }

    /**
     * @param  list<Word>  $words
     * @param  array{topic: float, procedural: float, attitudinal: float}  $columns
     * @return array<'topic'|'procedural'|'attitudinal', list<Word>>
     */
    private function splitColumns(array $words, array $columns): array
    {
        $split = [];

        foreach ($words as $word) {
            $column = match (true) {
                $word['x'] >= $columns['attitudinal'] => 'attitudinal',
                $word['x'] >= $columns['procedural'] => 'procedural',
                default => 'topic',
            };

            $split[$column][] = $word;
        }

        return $split;
    }

    /**
     * Words of each page, without the page header, and the page height.
     *
     * @return list<array{0: list<Word>, 1: float}>
     */
    private function pages(string $xhtml): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$xhtml);
        libxml_use_internal_errors($previous);

        $pages = [];

        foreach ($document->getElementsByTagName('page') as $page) {
            $words = [];

            foreach ($page->getElementsByTagName('word') as $word) {
                /** @var DOMElement $word */
                $text = trim($word->textContent);
                $y = (float) $word->getAttribute('ymin');

                if ($text === '' || $y < self::PAGE_HEADER_BOTTOM) {
                    continue;
                }

                $words[] = ['x' => (float) $word->getAttribute('xmin'), 'xMax' => (float) $word->getAttribute('xmax'), 'y' => $y, 'text' => $text];
            }

            $pages[] = [$words, (float) $page->getAttribute('height')];
        }

        return $pages;
    }

    /**
     * Groups the words of a page into visual lines, left to right.
     *
     * @param  list<Word>  $words
     * @return list<list<Word>>
     */
    private function rows(array $words): array
    {
        usort($words, fn (array $a, array $b): int => [$a['y'], $a['x']] <=> [$b['y'], $b['x']]);

        $rows = [];

        foreach ($words as $word) {
            $last = array_key_last($rows);

            if ($last !== null && abs($rows[$last][0]['y'] - $word['y']) < 3) {
                $rows[$last][] = $word;
            } else {
                $rows[] = [$word];
            }
        }

        foreach ($rows as &$row) {
            usort($row, fn (array $a, array $b): int => $a['x'] <=> $b['x']);
        }

        return $rows;
    }

    /**
     * @param  list<Word>  $words
     */
    private function join(array $words): string
    {
        return $this->tidy(implode(' ', array_column($words, 'text')));
    }

    private function tidy(string $text): string
    {
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        // Words split at the end of a line by the PDF ("Floyd- Warshall").
        return trim(preg_replace('/(\p{L})- (\p{Lu})/u', '$1-$2', $text) ?? $text);
    }
}
