<?php

use App\Actions\Moodle\AnalyzeMoodleCourse;
use App\Enums\MoodleCheck;
use App\Enums\MoodleSyncStatus;
use App\Enums\ReviewItemSource;
use App\Enums\ReviewStatus;
use App\Enums\VerificationMode;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\Criterion;
use App\Models\MoodleSyncRun;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * A Moodle course with a general section and weeks 1 to 4.
 *
 * @return list<array<string, mixed>>
 */
function moodleCourseContents(): array
{
    $module = fn (string $modname, string $name, int $visible = 1): array => ['id' => random_int(1, 99999), 'modname' => $modname, 'name' => $name, 'visible' => $visible];

    return [
        ['id' => 1, 'section' => 0, 'name' => 'General', 'modules' => [
            $module('label', 'Bienvenida al curso'),
            $module('resource', 'Sílabo de Algorítmica 1'),
            $module('resource', 'Lineamientos de evaluación', 0),
        ]],
        ['id' => 2, 'section' => 1, 'name' => 'Semana 1', 'modules' => [$module('resource', 'PPT Introducción'), $module('url', 'Video: qué es un algoritmo')]],
        ['id' => 3, 'section' => 2, 'name' => 'Semana 2', 'modules' => [$module('resource', 'PPT Pseudocódigo'), $module('assign', 'Tarea 1')]],
        ['id' => 4, 'section' => 3, 'name' => 'Semana 3', 'modules' => [$module('forum', 'Foro de consultas')]],
        ['id' => 5, 'section' => 4, 'name' => 'Semana 4', 'modules' => [$module('resource', 'PPT Variables'), $module('resource', 'Lectura complementaria')]],
    ];
}

beforeEach(function () {
    config()->set('monitoring.moodle.url', 'https://auladigital.ucss.edu.pe');
    config()->set('monitoring.moodle.token', 'token-de-prueba');
    Sleep::fake();

    $this->reviewer = User::factory()->reviewer()->create();
    $this->period = AcademicPeriod::factory()->create(['starts_on' => today()->subWeeks(3)->subDay(), 'ends_on' => today()->addMonths(3), 'total_weeks' => 17]);
    $this->course = Course::factory()->reviewedBy($this->reviewer)->create([
        'academic_period_id' => $this->period->id,
        'moodle_course_id' => null,
        'moodle_url' => 'https://auladigital.ucss.edu.pe/course/view.php?id=4321',
    ]);
    $this->stage = ReviewStage::factory()->create(['academic_period_id' => $this->period->id, 'start_week' => 1, 'end_week' => 6]);
    $this->review = Review::factory()->create([
        'course_id' => $this->course->id,
        'review_stage_id' => $this->stage->id,
        'reviewer_id' => $this->reviewer->id,
        'status' => ReviewStatus::InProgress,
    ]);

    $scale = [['label' => 'Nunca', 'value' => 0], ['label' => 'A veces', 'value' => 2], ['label' => 'Casi siempre', 'value' => 3], ['label' => 'Siempre', 'value' => 4]];

    $this->itemFor = function (MoodleCheck $check, VerificationMode $mode) use ($scale) {
        $criterion = Criterion::factory()->create(['code' => strtoupper($check->value), 'moodle_check' => $check, 'verification_mode' => $mode]);

        return $this->review->items()->create([
            'criterion_id' => $criterion->id,
            'criterion_code' => $criterion->code,
            'criterion_name' => $criterion->name,
            'criterion_description' => 'x',
            'category_name' => '2.2',
            'weight' => 1,
            'scale_snapshot' => $scale,
        ]);
    };
});

test('the analysis counts only visible items and weeks already reached', function () {
    $analysis = app(AnalyzeMoodleCourse::class)->handle(
        moodleCourseContents(),
        $this->stage,
        CarbonImmutable::parse('2026-08-24'),
        17,
        CarbonImmutable::parse('2026-09-16'),
    );

    expect($analysis['weeks_reached'])->toBe([1, 2, 3, 4])
        ->and($analysis['weeks_pending'])->toBe([5, 6])
        ->and($analysis['checks']['welcome']['found'])->toBeTrue()
        ->and($analysis['checks']['syllabus']['found'])->toBeTrue()
        ->and($analysis['checks']['evaluation_guidelines']['found'])->toBeFalse()
        ->and($analysis['checks']['weekly_content']['ratio'])->toBe(0.75)
        ->and($analysis['checks']['weekly_content']['weeks_missing'])->toBe([3])
        ->and($analysis['checks']['weekly_readings']['weeks_found'])->toBe([4])
        ->and($analysis['checks']['weekly_activities']['weeks_found'])->toBe([2, 3])
        ->and($analysis['checks']['feedback']['ratio'])->toBe(0.0);
});

test('a ratio becomes the closest value of the scale, the lower one on a tie', function () {
    $scale = [['label' => 'Nunca', 'value' => 0], ['label' => 'A veces', 'value' => 2], ['label' => 'Siempre', 'value' => 4]];
    $analyze = app(AnalyzeMoodleCourse::class);

    expect($analyze->valueFor(0.8, $scale))->toBe(4.0)
        ->and($analyze->valueFor(0.75, $scale))->toBe(2.0)
        ->and($analyze->valueFor(0.5, $scale))->toBe(2.0)
        ->and($analyze->valueFor(0.2, $scale))->toBe(0.0);
});

test('syncing proposes results; automatic criteria are rated and mixed ones wait for the reviewer', function () {
    Http::fake(['auladigital.ucss.edu.pe/*' => Http::response(moodleCourseContents())]);
    $this->travelTo($this->period->starts_on->addWeeks(3)->addDays(2));

    $syllabus = ($this->itemFor)(MoodleCheck::Syllabus, VerificationMode::Automatic);
    $content = ($this->itemFor)(MoodleCheck::WeeklyContent, VerificationMode::Mixed);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.moodle-sync', $this->review))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    Http::assertSent(fn ($request) => $request['wsfunction'] === 'core_course_get_contents' && (int) $request['courseid'] === 4321);

    $run = MoodleSyncRun::query()->sole();
    $syllabus->refresh();
    $content->refresh();

    expect($run->status)->toBe(MoodleSyncStatus::Succeeded)
        ->and($run->attempts)->toBe(1)
        ->and($run->summary['proposed'])->toBe(2)
        ->and($syllabus->automatic_value)->toBe(4.0)
        ->and($syllabus->final_value)->toBe(4.0)
        ->and($syllabus->source)->toBe(ReviewItemSource::Automatic)
        ->and($content->automatic_value)->toBe(3.0)
        ->and($content->final_value)->toBeNull()
        ->and($content->automatic_details['weeks_missing'])->toBe([3]);
});

test('a criterion already rated by the reviewer is never overwritten', function () {
    Http::fake(['auladigital.ucss.edu.pe/*' => Http::response(moodleCourseContents())]);
    $item = ($this->itemFor)(MoodleCheck::EvaluationGuidelines, VerificationMode::Automatic);
    $item->update(['final_value' => 4, 'manual_value' => 4, 'source' => ReviewItemSource::Manual]);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $this->review));

    $item->refresh();

    expect($item->automatic_value)->toBe(0.0)
        ->and($item->final_value)->toBe(4.0)
        ->and($item->source)->toBe(ReviewItemSource::Manual);
});

test('server errors are retried three times and then the run stops and is reported', function () {
    Http::fake(['auladigital.ucss.edu.pe/*' => Http::response('Error', 503)]);
    ($this->itemFor)(MoodleCheck::Syllabus, VerificationMode::Automatic);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $this->review));

    $run = MoodleSyncRun::query()->sole();

    Http::assertSentCount(3);
    Sleep::assertSleptTimes(2);
    expect($run->status)->toBe(MoodleSyncStatus::Failed)
        ->and($run->attempts)->toBe(3)
        ->and($run->error)->toContain('Se intentó 3 veces');
});

test('connection failures are also limited to three attempts', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $this->review));

    expect(MoodleSyncRun::query()->sole()->attempts)->toBe(3);
});

test('an invalid token fails at once without retrying', function () {
    Http::fake(['auladigital.ucss.edu.pe/*' => Http::response(['exception' => 'moodle_exception', 'errorcode' => 'invalidtoken', 'message' => 'Ficha (token) no válida'])]);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $this->review));

    $run = MoodleSyncRun::query()->sole();

    Http::assertSentCount(1);
    expect($run->status)->toBe(MoodleSyncStatus::Failed)
        ->and($run->error)->toBe('El token institucional de Moodle (MOODLE_TOKEN) no es válido.');
});

test('without a token or a Moodle course id nothing is requested', function () {
    Http::fake();
    config()->set('monitoring.moodle.token', null);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $this->review));
    expect(MoodleSyncRun::query()->latest('id')->first()->error)->toContain('MOODLE_TOKEN');

    config()->set('monitoring.moodle.token', 'token-de-prueba');
    $this->course->update(['moodle_url' => null]);

    $this->actingAs($this->reviewer)->post(route('reviews.moodle-sync', $this->review->fresh()));
    expect(MoodleSyncRun::query()->latest('id')->first()->error)->toContain('ID de curso de Moodle');

    Http::assertNothingSent();
});

test('only the reviewer of an open review can sync it', function () {
    Http::fake();

    $this->actingAs(User::factory()->reviewer()->create())
        ->post(route('reviews.moodle-sync', $this->review))
        ->assertForbidden();

    $this->review->update(['status' => ReviewStatus::Completed]);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.moodle-sync', $this->review))
        ->assertForbidden();

    Http::assertNothingSent();
});

test('the connection check command reports the site and the course', function () {
    Http::fake([
        'auladigital.ucss.edu.pe/*' => Http::sequence()
            ->push(['sitename' => 'Aula Digital UCSS', 'fullname' => 'Servicio Monitoreo', 'release' => '4.3', 'functions' => [['name' => 'core_course_get_contents']]])
            ->push(moodleCourseContents()),
    ]);

    $this->artisan('moodle:check', ['course' => 4321])
        ->expectsOutputToContain('Conexión correcta con Moodle')
        ->expectsOutputToContain('5 secciones')
        ->assertSuccessful();
});
