<?php

namespace App\Actions\Moodle;

use App\Enums\MoodleCheck;
use App\Models\ReviewStage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Turns the contents of a Moodle course (core_course_get_contents) into a
 * preliminary result for each automatic check.
 *
 * Sections named "Semana N" (or numbered sections) are the weeks of the
 * semester; section 0 is the general section. Only visible items count, and
 * weeks not reached yet are never counted as missing.
 */
class AnalyzeMoodleCourse
{
    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array{weeks_reached: list<int>, weeks_pending: list<int>, sections: int, modules: int, checks: array<string, array{ratio: float|null, found: bool, weeks_found: list<int>, weeks_missing: list<int>, items: list<string>, note: string}>}
     */
    public function handle(array $sections, ReviewStage $stage, CarbonImmutable $periodStart, int $totalWeeks, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $currentWeek = (int) floor($periodStart->startOfDay()->diffInDays($today->startOfDay(), false) / 7) + 1;
        $lastReachedWeek = min($stage->end_week, $currentWeek);

        $weeksReached = $lastReachedWeek >= $stage->start_week ? range($stage->start_week, $lastReachedWeek) : [];
        $weeksPending = array_values(array_diff(range($stage->start_week, $stage->end_week), $weeksReached));

        $modulesByWeek = [];
        $generalModules = [];
        $allModules = [];

        foreach ($sections as $section) {
            $week = $this->weekOf($section, $totalWeeks);
            $modules = array_values(array_filter(
                is_array($section['modules'] ?? null) ? $section['modules'] : [],
                fn ($module): bool => is_array($module) && (int) ($module['visible'] ?? 1) === 1,
            ));

            $allModules = [...$allModules, ...$modules];

            if ($week === null) {
                $generalModules = [...$generalModules, ...$modules];
            } else {
                $modulesByWeek[$week] = [...($modulesByWeek[$week] ?? []), ...$modules];
            }
        }

        $checks = [];

        foreach (MoodleCheck::cases() as $check) {
            $checks[$check->value] = $check->isWeekly()
                ? $this->weeklyCheck($check, $modulesByWeek, $weeksReached)
                : $this->courseCheck($check, $generalModules, $allModules);
        }

        return [
            'weeks_reached' => $weeksReached,
            'weeks_pending' => $weeksPending,
            'sections' => count($sections),
            'modules' => count($allModules),
            'checks' => $checks,
        ];
    }

    /**
     * Turn a ratio (0..1) into the closest value of the snapshotted scale. On a tie
     * the lower value wins, so the preliminary result never over-rates the course.
     *
     * @param  list<array{label: string, value: float|int}>  $scale
     */
    public function valueFor(float $ratio, array $scale): ?float
    {
        $values = array_map(fn (array $option): float => (float) $option['value'], $scale);

        if ($values === []) {
            return null;
        }

        $target = min($values) + $ratio * (max($values) - min($values));

        usort($values, fn (float $a, float $b): int => abs($a - $target) <=> abs($b - $target) ?: $a <=> $b);

        return $values[0];
    }

    /**
     * @param  array<int, array<int, array<string, mixed>>>  $modulesByWeek
     * @param  list<int>  $weeksReached
     * @return array{ratio: float|null, found: bool, weeks_found: list<int>, weeks_missing: list<int>, items: list<string>, note: string}
     */
    private function weeklyCheck(MoodleCheck $check, array $modulesByWeek, array $weeksReached): array
    {
        $weeks = $weeksReached;

        // Feedback only applies to weeks that had activities to give feedback on.
        if ($check === MoodleCheck::Feedback) {
            $weeks = array_values(array_filter(
                $weeksReached,
                fn (int $week): bool => $this->matching(MoodleCheck::WeeklyActivities, $modulesByWeek[$week] ?? []) !== [],
            ));
        }

        if ($weeks === []) {
            return [
                'ratio' => null,
                'found' => false,
                'weeks_found' => [],
                'weeks_missing' => [],
                'items' => [],
                'note' => $check === MoodleCheck::Feedback
                    ? 'Aún no hay semanas con actividades para verificar la retroalimentación.'
                    : 'Aún no hay semanas evaluables en esta etapa.',
            ];
        }

        $found = [];
        $items = [];

        foreach ($weeks as $week) {
            $matches = $this->matching($check, $modulesByWeek[$week] ?? []);

            if ($matches !== []) {
                $found[] = $week;
                $items = [...$items, ...array_map(fn (string $name): string => "Semana {$week}: {$name}", $matches)];
            }
        }

        $missing = array_values(array_diff($weeks, $found));

        return [
            'ratio' => (float) count($found) / count($weeks),
            'found' => $found !== [],
            'weeks_found' => $found,
            'weeks_missing' => $missing,
            'items' => array_slice($items, 0, 15),
            'note' => $missing === []
                ? 'Encontrado en todas las semanas evaluadas.'
                : 'Falta en '.(count($missing) === 1 ? 'la semana ' : 'las semanas ').implode(', ', $missing).'.',
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $generalModules
     * @param  array<int, array<string, mixed>>  $allModules
     * @return array{ratio: float|null, found: bool, weeks_found: list<int>, weeks_missing: list<int>, items: list<string>, note: string}
     */
    private function courseCheck(MoodleCheck $check, array $generalModules, array $allModules): array
    {
        $matches = $this->matching($check, $generalModules) ?: $this->matching($check, $allModules);

        return [
            'ratio' => $matches === [] ? 0.0 : 1.0,
            'found' => $matches !== [],
            'weeks_found' => [],
            'weeks_missing' => [],
            'items' => array_slice($matches, 0, 10),
            'note' => $matches === [] ? 'No se encontró en el aula.' : 'Encontrado en el aula.',
        ];
    }

    /**
     * Names of the visible modules that satisfy the check.
     *
     * @param  array<int, array<string, mixed>>  $modules
     * @return list<string>
     */
    private function matching(MoodleCheck $check, array $modules): array
    {
        $keywords = $check->keywords();
        $names = [];

        foreach ($modules as $module) {
            if (! in_array($module['modname'] ?? null, $check->moduleTypes(), true)) {
                continue;
            }

            $name = is_string($module['name'] ?? null) ? $module['name'] : '';
            $searchable = $this->normalize($name.' '.(is_string($module['description'] ?? null) ? strip_tags($module['description']) : ''));

            if ($keywords !== null && ! Str::contains($searchable, $keywords)) {
                continue;
            }

            $names[] = trim($name) !== '' ? trim($name) : (string) $module['modname'];
        }

        return $names;
    }

    /**
     * Week of a section: "Semana 3" in its name, or its position. Null for the general section.
     *
     * @param  array<string, mixed>  $section
     */
    private function weekOf(array $section, int $totalWeeks): ?int
    {
        $name = $this->normalize(is_string($section['name'] ?? null) ? $section['name'] : '');

        if (preg_match('/semana\s*(\d{1,2})/', $name, $matches) === 1) {
            $week = (int) $matches[1];

            return $week >= 1 && $week <= $totalWeeks ? $week : null;
        }

        $position = (int) ($section['section'] ?? 0);

        return $position >= 1 && $position <= $totalWeeks ? $position : null;
    }

    private function normalize(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }
}
