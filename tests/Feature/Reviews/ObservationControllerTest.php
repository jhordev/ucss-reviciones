<?php

use App\Enums\ObservationStatus;
use App\Enums\ReviewStatus;
use App\Models\Course;
use App\Models\Criterion;
use App\Models\Observation;
use App\Models\Review;
use App\Models\ReviewStage;
use App\Models\User;

beforeEach(function () {
    $this->reviewer = User::factory()->reviewer()->create();
    $this->course = Course::factory()->reviewedBy($this->reviewer)->create();

    [$this->firstStage, $this->secondStage] = ReviewStage::factory()->count(2)
        ->sequence(['number' => 1, 'start_week' => 1, 'end_week' => 6], ['number' => 2, 'start_week' => 7, 'end_week' => 12])
        ->create(['academic_period_id' => $this->course->academic_period_id]);

    $this->criterion = Criterion::factory()->create(['code' => 'LECTURAS']);

    $this->firstReview = Review::factory()->create([
        'course_id' => $this->course->id,
        'review_stage_id' => $this->firstStage->id,
        'reviewer_id' => $this->reviewer->id,
        'status' => ReviewStatus::InProgress,
    ]);
    $this->firstReview->items()->create([
        'criterion_id' => $this->criterion->id,
        'criterion_code' => 'LECTURAS',
        'criterion_name' => 'Lecturas',
        'criterion_description' => 'Agrega lecturas.',
        'category_name' => '2.2',
        'weight' => 1,
        'scale_snapshot' => [['label' => 'Nunca', 'value' => 0], ['label' => 'Siempre', 'value' => 4]],
    ]);
});

function secondReview(): Review
{
    test()->firstReview->update(['status' => ReviewStatus::Completed]);

    return Review::factory()->create([
        'course_id' => test()->course->id,
        'review_stage_id' => test()->secondStage->id,
        'reviewer_id' => test()->reviewer->id,
        'status' => ReviewStatus::InProgress,
    ]);
}

test('the reviewer registers an observation linked to a criterion of the review', function () {
    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.store', $this->firstReview), [
            'criterion_id' => $this->criterion->id,
            'week_number' => 3,
            'description' => 'No se publicó la lectura de la semana 3.',
        ])
        ->assertSessionHasNoErrors();

    $observation = $this->firstReview->observations()->sole();

    expect($observation->status)->toBe(ObservationStatus::Pending)
        ->and($observation->course_id)->toBe($this->course->id)
        ->and($observation->created_by)->toBe($this->reviewer->id);
});

test('an observation cannot reference a criterion outside the review', function () {
    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.store', $this->firstReview), [
            'criterion_id' => Criterion::factory()->create()->id,
            'description' => 'Observación cualquiera.',
        ])
        ->assertSessionHasErrors(['criterion_id']);
});

test('observations cannot be added to a closed review or by other reviewers', function () {
    $this->actingAs(User::factory()->reviewer()->create())
        ->post(route('reviews.observations.store', $this->firstReview), ['description' => 'Intento ajeno.'])
        ->assertForbidden();

    $this->firstReview->update(['status' => ReviewStatus::Completed]);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.store', $this->firstReview), ['description' => 'Fuera de tiempo.'])
        ->assertForbidden();
});

test('the next stage review lists pending observations and requires their follow-up to close', function () {
    $observation = Observation::factory()->create([
        'course_id' => $this->course->id,
        'review_id' => $this->firstReview->id,
        'criterion_id' => $this->criterion->id,
    ]);
    $review = secondReview();

    $this->actingAs($this->reviewer)
        ->get(route('reviews.show', $review))
        ->assertInertia(fn ($page) => $page
            ->has('observationsToVerify', 1)
            ->where('observationsToVerify.0.id', $observation->id)
            ->where('observationsToVerify.0.stage', 1));

    expect(collect($review->closingIssues())->contains(fn (string $issue) => str_contains($issue, '1 observación')))->toBeTrue();
});

test('verifying an observation records the history and marks it resolved in this review', function () {
    $observation = Observation::factory()->create(['course_id' => $this->course->id, 'review_id' => $this->firstReview->id]);
    $review = secondReview();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.follow-ups.store', [$review, $observation]), ['new_status' => 'partially_resolved', 'comment' => 'Falta la semana 4.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.follow-ups.store', [$review, $observation]), ['new_status' => 'resolved'])
        ->assertSessionHasNoErrors();

    $observation->refresh();
    $followUp = $observation->followUps()->sole();

    expect($observation->status)->toBe(ObservationStatus::Resolved)
        ->and($observation->resolved_in_review_id)->toBe($review->id)
        ->and($followUp->previous_status)->toBe(ObservationStatus::Pending)
        ->and($followUp->new_status)->toBe(ObservationStatus::Resolved)
        ->and($followUp->verified_by)->toBe($this->reviewer->id)
        ->and($review->closingIssues())->not->toContain('Registra el seguimiento de 1 observación(es) de etapas anteriores.');
});

test('a follow-up that is not resolved requires a comment', function () {
    $observation = Observation::factory()->create(['course_id' => $this->course->id, 'review_id' => $this->firstReview->id]);
    $review = secondReview();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.follow-ups.store', [$review, $observation]), ['new_status' => 'not_resolved'])
        ->assertSessionHasErrors(['comment']);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.follow-ups.store', [$review, $observation]), ['new_status' => 'pending', 'comment' => 'x'])
        ->assertSessionHasErrors(['new_status']);
});

test('observations of another course or of the same stage cannot be followed up', function () {
    $foreign = Observation::factory()->create();
    $sameStage = Observation::factory()->create(['course_id' => $this->course->id, 'review_id' => $this->firstReview->id]);

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.follow-ups.store', [$this->firstReview, $foreign]), ['new_status' => 'resolved'])
        ->assertNotFound();

    $this->actingAs($this->reviewer)
        ->post(route('reviews.observations.follow-ups.store', [$this->firstReview, $sameStage]), ['new_status' => 'resolved'])
        ->assertNotFound();
});

test('an observation with follow-up can no longer be edited or deleted', function () {
    $observation = Observation::factory()->create(['course_id' => $this->course->id, 'review_id' => $this->firstReview->id]);
    $observation->followUps()->create([
        'previous_status' => ObservationStatus::Pending,
        'new_status' => ObservationStatus::InProgress,
        'comment' => 'En curso',
    ]);

    $this->actingAs($this->reviewer)
        ->delete(route('reviews.observations.destroy', [$this->firstReview, $observation]))
        ->assertForbidden();

    $this->assertModelExists($observation);
});

test('the observation list shows only the courses of the reviewer and filters open ones', function () {
    Observation::factory()->create(['course_id' => $this->course->id, 'review_id' => $this->firstReview->id]);
    Observation::factory()->create(['course_id' => $this->course->id, 'review_id' => $this->firstReview->id, 'status' => ObservationStatus::Resolved]);
    Observation::factory()->create(['course_id' => Course::factory()->create(['academic_period_id' => $this->course->academic_period_id])->id]);

    $this->actingAs($this->reviewer)
        ->get(route('observations.index', ['period' => $this->course->academic_period_id, 'status' => 'open']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('observations/index')->has('observations.data', 1));
});
