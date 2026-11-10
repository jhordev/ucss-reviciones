<?php

namespace App\Actions\Moodle;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Reads the HTML of the Aula Digital (Moodle 3.11, Boost theme):
 *
 * - course/view.php: sections ("Semana N") with their resources and activities,
 *   in the same shape as the web service core_course_get_contents.
 * - user/index.php: teachers' names and the number of students (only counted).
 */
class ParseMoodlePages
{
    /**
     * @return array{course_name: string|null, sections: list<array{section: int, name: string, modules: list<array{modname: string, name: string, visible: int}>}>, section_links: list<int>}
     */
    public function course(string $html): array
    {
        $xpath = $this->xpath($html);
        $sections = [];
        $sectionLinks = [];

        foreach ($this->nodes($xpath, "//li[starts-with(@id, 'section-') and {$this->classIs('section')}]") as $sectionNode) {
            $number = (int) substr($sectionNode->getAttribute('id'), strlen('section-'));
            $nameNode = $this->first($xpath, ".//*[{$this->classIs('sectionname')}]", $sectionNode);
            $sectionHidden = in_array('hidden', preg_split('/\s+/', $sectionNode->getAttribute('class')) ?: [], true);

            $modules = [];

            foreach ($this->nodes($xpath, ".//li[{$this->classIs('activity')}]", $sectionNode) as $activity) {
                $module = $this->module($xpath, $activity, $sectionHidden);

                if ($module !== null) {
                    $modules[] = $module;
                }
            }

            $sections[] = [
                'section' => $number,
                'name' => $nameNode !== null ? $this->text($nameNode) : $sectionNode->getAttribute('aria-label'),
                'modules' => $modules,
            ];
        }

        // Course formats that show one section per page only list links to them.
        foreach ($this->nodes($xpath, "//a[contains(@href, 'course/view.php') and contains(@href, 'section=')]") as $link) {
            if (preg_match('/[?&]section=(\d+)/', $link->getAttribute('href'), $matches) === 1) {
                $sectionLinks[] = (int) $matches[1];
            }
        }

        $title = $this->first($xpath, "//div[contains(@class, 'page-header-headings')]//h1") ?? $this->first($xpath, '//h1');

        return [
            'course_name' => $title !== null ? $this->text($title) : null,
            'sections' => $sections,
            'section_links' => array_values(array_unique($sectionLinks)),
        ];
    }

    /**
     * @return array{teachers: list<string>, students: int, readable: bool}
     */
    public function participants(string $html): array
    {
        $xpath = $this->xpath($html);
        $rows = $this->nodes($xpath, "//table[@id='participants']//tbody/tr[not(contains(@class, 'emptyrow'))]");

        if ($rows === []) {
            return ['teachers' => [], 'students' => 0, 'readable' => false];
        }

        $teachers = [];
        $students = 0;

        foreach ($rows as $row) {
            $text = $this->normalize($this->text($row));

            if (preg_match('/profesor|docente|teacher/', $text) === 1) {
                $link = $this->first($xpath, ".//a[contains(@href, '/user/view.php') or contains(@href, '/user/profile.php')]", $row);
                $name = $link !== null ? $this->text($link) : '';

                if ($name !== '') {
                    $teachers[] = $name;
                }
            } elseif (preg_match('/estudiante|student|alumno/', $text) === 1) {
                $students++;
            }
        }

        return ['teachers' => array_values(array_unique($teachers)), 'students' => $students, 'readable' => true];
    }

    /**
     * @return array{modname: string, name: string, visible: int}|null
     */
    private function module(DOMXPath $xpath, DOMElement $activity, bool $sectionHidden): ?array
    {
        if (preg_match('/\bmodtype_(\w+)\b/', $activity->getAttribute('class'), $matches) !== 1) {
            return null;
        }

        $nameNode = $this->first($xpath, ".//*[{$this->classIs('instancename')}]", $activity);

        if ($nameNode !== null) {
            // Drop the screen-reader suffix (" Archivo", " URL"...).
            foreach ($this->nodes($xpath, ".//*[contains(@class, 'accesshide')]", $nameNode) as $hidden) {
                $hidden->parentNode?->removeChild($hidden);
            }

            $name = $this->text($nameNode);
        } else {
            $contentNode = $this->first($xpath, ".//*[contains(@class, 'contentwithoutlink') or contains(@class, 'no-overflow')]", $activity);
            $name = mb_substr($this->text($contentNode ?? $activity), 0, 160);
        }

        $hidden = $sectionHidden
            || $this->first($xpath, ".//*[{$this->classIs('dimmed')} or {$this->classIs('dimmed_text')}]", $activity) !== null
            || preg_match('/oculto para estudiantes|hidden from students/', $this->normalize($this->text($activity))) === 1;

        return ['modname' => $matches[1], 'name' => $name, 'visible' => $hidden ? 0 : 1];
    }

    /**
     * XPath condition: the element has exactly this CSS class.
     */
    private function classIs(string $class): string
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')";
    }

    /**
     * @return list<DOMElement>
     */
    private function nodes(DOMXPath $xpath, string $query, ?DOMNode $context = null): array
    {
        $result = $xpath->query($query, $context);

        if ($result === false) {
            return [];
        }

        $elements = [];

        foreach ($result as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private function first(DOMXPath $xpath, string $query, ?DOMNode $context = null): ?DOMElement
    {
        return $this->nodes($xpath, $query, $context)[0] ?? null;
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function text(DOMNode $node): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }

    private function normalize(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }
}
