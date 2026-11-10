<?php

use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Criterion;
use App\Models\ReviewStage;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->period = AcademicPeriod::factory()->create([
        'starts_on' => '2027-03-22',
        'ends_on' => '2027-07-18',
        'total_weeks' => 17,
    ]);
});

test('administrators can open the stages of a period', function () {
    ReviewStage::factory()->for($this->period)->create();

    $this->actingAs($this->admin)
        ->get(route('admin.academic-periods.review-stages.index', $this->period))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/review-stages/index')->has('stages', 1));
});

test('reviewers cannot manage stages', function () {
    $this->actingAs(User::factory()->reviewer()->create())
        ->post(route('admin.academic-periods.review-stages.generate', $this->period))
        ->assertForbidden();
});

test('a stage must stay within the period weeks and dates', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.academic-periods.review-stages.store', $this->period), [
            'number' => 1,
            'name' => 'Primera revisión',
            'start_week' => 5,
            'end_week' => 18,
            'opens_on' => '2027-01-01',
        ])
        ->assertSessionHasErrors(['end_week', 'opens_on']);
});

test('stages of the same period cannot overlap', function () {
    ReviewStage::factory()->for($this->period)->create(['number' => 1, 'start_week' => 1, 'end_week' => 6]);

    $this->actingAs($this->admin)
        ->post(route('admin.academic-periods.review-stages.store', $this->period), [
            'number' => 2,
            'name' => 'Segunda revisión',
            'start_week' => 6,
            'end_week' => 12,
        ])
        ->assertSessionHasErrors(['start_week']);

    $this->actingAs($this->admin)
        ->post(route('admin.academic-periods.review-stages.store', $this->period), [
            'number' => 2,
            'name' => 'Segunda revisión',
            'start_week' => 7,
            'end_week' => 12,
            'opens_on' => '2027-05-03',
            'closes_on' => '2027-06-13',
        ])
        ->assertSessionHasNoErrors();
});

test('editing a stage does not collide with itself', function () {
    $stage = ReviewStage::factory()->for($this->period)->create(['number' => 1, 'start_week' => 1, 'end_week' => 6]);

    $this->actingAs($this->admin)
        ->put(route('admin.review-stages.update', $stage), [
            'number' => 1,
            'name' => 'Primera revisión',
            'start_week' => 1,
            'end_week' => 7,
            'opens_on' => '2027-03-22',
            'closes_on' => '2027-05-09',
        ])
        ->assertSessionHasNoErrors();

    expect($stage->fresh()->end_week)->toBe(7);
});

test('generating stages copies the criteria of the latest period', function () {
    $previous = AcademicPeriod::factory()->create(['starts_on' => '2026-08-24', 'ends_on' => '2026-12-20']);
    [$resources, $feedback] = Criterion::factory()->count(2)->create();
    ReviewStage::factory()->for($previous)->create(['number' => 1])->criteria()->attach($resources);
    ReviewStage::factory()->for($previous)->create(['number' => 2, 'start_week' => 7, 'end_week' => 12])->criteria()->attach([$resources->id, $feedback->id]);

    $this->actingAs($this->admin)
        ->post(route('admin.academic-periods.review-stages.generate', $this->period))
        ->assertRedirect(route('admin.academic-periods.review-stages.index', $this->period));

    $stages = $this->period->reviewStages()->with('criteria')->orderBy('number')->get();

    expect($stages->map(fn (ReviewStage $stage) => [
        $stage->number, $stage->start_week, $stage->end_week, $stage->opens_on->toDateString(), $stage->closes_on->toDateString(),
    ])->all())->toBe([
        [1, 1, 6, '2027-03-22', '2027-05-02'],
        [2, 7, 12, '2027-05-03', '2027-06-13'],
        [3, 13, 17, '2027-06-14', '2027-07-18'],
    ])
        ->and($stages[0]->criteria->modelKeys())->toBe([$resources->id])
        ->and($stages[1]->criteria->modelKeys())->toEqualCanonicalizing([$resources->id, $feedback->id])
        ->and($stages[2]->criteria)->toBeEmpty();
});

test('generating stages without a previous period assigns every active criterion', function () {
    $active = Criterion::factory()->create();
    Criterion::factory()->create(['is_active' => false]);

    $this->actingAs($this->admin)->post(route('admin.academic-periods.review-stages.generate', $this->period));

    $this->period->reviewStages()->each(
        fn (ReviewStage $stage) => expect($stage->criteria()->pluck('criteria.id')->all())->toBe([$active->id]),
    );
});

test('saving the matrix syncs criteria per stage and audits the change', function () {
    [$first, $second] = ReviewStage::factory()->for($this->period)->count(2)
        ->sequence(['number' => 1, 'start_week' => 1, 'end_week' => 6], ['number' => 2, 'start_week' => 7, 'end_week' => 12])
        ->create();
    [$resources, $feedback] = Criterion::factory()->count(2)->create();
    $first->criteria()->attach([$resources->id, $feedback->id]);

    $this->actingAs($this->admin)
        ->put(route('admin.academic-periods.review-stages.criteria', $this->period), [
            'stages' => [$second->id => [$resources->id, $feedback->id]],
        ])
        ->assertRedirect(route('admin.academic-periods.review-stages.index', $this->period));

    expect($first->criteria()->count())->toBe(0)
        ->and($second->criteria()->count())->toBe(2)
        ->and(AuditLog::query()->where('event', 'criteria_synced')->count())->toBe(2);
});

test('the matrix rejects stages from another period', function () {
    $foreign = ReviewStage::factory()->create();
    $criterion = Criterion::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.academic-periods.review-stages.criteria', $this->period), [
            'stages' => [$foreign->id => [$criterion->id]],
        ])
        ->assertSessionHasErrors(['stages']);

    expect($foreign->criteria()->count())->toBe(0);
});
