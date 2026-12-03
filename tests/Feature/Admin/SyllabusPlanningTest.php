<?php

use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Syllabus;
use App\Models\User;
use App\Support\Syllabi\OfficialSyllabusParser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

function syllabusFixture(string $name): string
{
    return (string) file_get_contents(base_path("tests/Fixtures/syllabi/{$name}.html"));
}

beforeEach(function () {
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->course = Course::factory()->create(['academic_period_id' => AcademicPeriod::factory()->create(['total_weeks' => 17])->id]);
});

test('the official format is read unit by unit and week by week', function () {
    $planning = (new OfficialSyllabusParser)->parse(syllabusFixture('fa-for-01'));

    expect(array_column($planning['units'], 'name'))->toBe([
        'Fundamentos del análisis de algoritmos',
        'Paradigmas de diseño de algoritmos',
        'Algoritmos sobre estructuras de datos y resolución de problemas',
        'Complejidad computacional y optimización de algoritmos',
    ])
        ->and($planning['units'][1]['learning_outcome'])->toStartWith('Al finalizar la unidad, el estudiante diseña algoritmos aplicando')
        ->and(array_column($planning['units'], 'weeks'))->toBe([4, 4, 4, 4])
        ->and(array_column($planning['weeks'], 'label'))->toBe(['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17/18'])
        ->and($planning['evaluations'])->toBe([
            ['name' => 'EXAMEN PARCIAL 1', 'percentage' => 10, 'week' => 5],
            ['name' => 'EXAMEN PARCIAL 2', 'percentage' => 20, 'week' => 9],
            ['name' => 'EXAMEN PARCIAL 3', 'percentage' => 20, 'week' => 13],
            ['name' => 'EXAMEN FINAL', 'percentage' => 30, 'week' => 17],
        ]);

    expect($planning['weeks'][1])->toMatchArray([
        'unit' => 1,
        'topic' => 'Relaciones de recurrencia',
        'contents' => ['Sumatorias.', 'Métodos de sustitución, árbol de recurrencia y Teorema Maestro.'],
        'procedural' => 'Resuelve recurrencias mediante métodos formales.',
        'attitudinal' => 'Mostrar y practicar disciplina académica en la resolución formal de recurrencias y demostraciones matemáticas.',
    ])
        ->and($planning['weeks'][11]['contents'])->toContain('Algoritmos de Dijkstra, Floyd-Warshall y Kruskal.', 'Laboratorio 3: Diseño e implementación de algoritmos con estructuras de datos')
        ->and($planning['weeks'][16]['unit'])->toBeNull();
});

test('other formats give no planning', function () {
    expect((new OfficialSyllabusParser)->parse(syllabusFixture('formato-antiguo')))
        ->toMatchArray(['units' => [], 'weeks' => []]);
});

test('uploading an official syllabus fills its units and weeks', function () {
    Process::fake(['*' => Process::result(syllabusFixture('fa-for-01'))]);

    $this->actingAs($this->admin)
        ->post(route('admin.courses.syllabi.store', $this->course), [
            'file' => UploadedFile::fake()->create('200266-DISEÑO DE ALGORITMOS.pdf', 200, 'application/pdf'),
        ])
        ->assertRedirect(route('admin.courses.show', $this->course))
        ->assertInertiaFlash('toast.type', 'success');

    $syllabus = $this->course->syllabi()->sole();
    $units = $syllabus->learningUnits;

    expect($units->map->only(['number', 'start_week', 'end_week'])->all())->toBe([
        ['number' => 1, 'start_week' => 1, 'end_week' => 4],
        ['number' => 2, 'start_week' => 5, 'end_week' => 8],
        ['number' => 3, 'start_week' => 9, 'end_week' => 12],
        ['number' => 4, 'start_week' => 13, 'end_week' => 16],
    ])->and($syllabus->weeklyContents()->count())->toBe(17);

    $week5 = $syllabus->weeklyContents()->where('week_number', 5)->sole();
    expect($week5->topic)->toBe('Paradigma Divide y Vencerás')
        ->and($week5->learning_unit_id)->toBe($units[1]->id)
        ->and($week5->planned_activities)->toStartWith("• Descomposición de problemas.\n• Casos de aplicación: búsqueda binaria")
        ->and($week5->planned_activities)->toContain("\n\nProcedimental: Diseña algoritmos utilizando la estrategia Divide y Vencerás")
        ->and($week5->expected_resources)->toBe('EXAMEN PARCIAL 1 (10%)');

    $week8 = $syllabus->weeklyContents()->where('week_number', 8)->sole();
    expect($week8->expected_resources)->toBe('Laboratorio 2: Implementación de paradigmas algorítmicos')
        ->and($week8->planned_activities)->not->toContain('Laboratorio 2');

    expect($syllabus->weeklyContents()->where('week_number', 15)->sole())
        ->expected_resources->toBeNull()
        ->planned_activities->toContain('• Evaluación experimental de algoritmos.');

    expect($syllabus->weeklyContents()->where('week_number', 17)->sole())
        ->topic->toBe('Examen Final')
        ->learning_unit_id->toBeNull();
});

test('a syllabus in another format is kept with a warning and its planning untouched', function () {
    Process::fake(['*' => Process::result(syllabusFixture('formato-antiguo'))]);

    $this->actingAs($this->admin)
        ->post(route('admin.courses.syllabi.store', $this->course), [
            'file' => UploadedFile::fake()->create('antiguo.pdf', 200, 'application/pdf'),
        ])
        ->assertInertiaFlash('toast.type', 'warning');

    expect($this->course->syllabi()->count())->toBe(1)
        ->and($this->course->syllabi()->sole()->learningUnits()->count())->toBe(0);
});

test('reading again replaces the planning typed by hand', function () {
    Process::fake(['*' => Process::result(syllabusFixture('fa-for-01'))]);
    Storage::disk('local')->put('syllabi/1/silabo.pdf', '%PDF');
    $syllabus = Syllabus::factory()->for($this->course)->create(['file_path' => 'syllabi/1/silabo.pdf', 'is_current' => true]);
    $syllabus->learningUnits()->create(['number' => 1, 'name' => 'Escrita a mano', 'start_week' => 1, 'end_week' => 8]);

    $this->actingAs($this->admin)
        ->post(route('admin.syllabi.read-planning', $syllabus))
        ->assertRedirect(route('admin.courses.show', $this->course))
        ->assertInertiaFlash('toast.message', 'Se leyeron 4 unidades y 17 semanas del sílabo.');

    expect($syllabus->learningUnits()->pluck('name')->first())->toBe('Fundamentos del análisis de algoritmos');

    Process::assertRan(fn ($process) => $process->command[0] === 'pdftotext' && str_ends_with($process->command[2], 'syllabi/1/silabo.pdf'));
});

test('only administrators can read the planning of a syllabus', function () {
    $syllabus = Syllabus::factory()->for($this->course)->create();

    $this->actingAs(User::factory()->reviewer()->create())
        ->post(route('admin.syllabi.read-planning', $syllabus))
        ->assertForbidden();
});
