<?php

use App\Enums\AcademicPeriodStatus;
use App\Enums\ReviewStatus;
use App\Models\AcademicPeriod;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Review;
use App\Models\ReviewItem;
use App\Models\ReviewStage;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('coordinators see the indicators of their program at their campus only', function () {
    $period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $course = Course::factory()->create(['academic_period_id' => $period->id]);
    Course::factory()->count(2)->create(['academic_period_id' => $period->id]);

    $this->actingAs(User::factory()->coordinator($course->campus, $course->program)->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('scope', 'program')
            ->where('totals.courses', 1)
            ->where('upcoming', []));
});

test('the dashboard summarizes progress, overdue reviews and closed-review compliance', function () {
    $period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $reviewer = User::factory()->reviewer()->create();
    $campus = Campus::factory()->create(['name' => 'Nueva Cajamarca']);
    $campus->reviewers()->attach($reviewer);
    [$first, $second, $third] = Course::factory()->count(3)->create([
        'academic_period_id' => $period->id,
        'campus_id' => $campus->id,
    ]);
    $closedStage = ReviewStage::factory()->create([
        'academic_period_id' => $period->id,
        'number' => 1,
        'opens_on' => today()->subMonth(),
        'closes_on' => today()->subDay(),
    ]);

    Review::factory()->create(['course_id' => $first->id, 'review_stage_id' => $closedStage->id, 'status' => ReviewStatus::Completed, 'compliance_percentage' => 90]);
    Review::factory()->create(['course_id' => $second->id, 'review_stage_id' => $closedStage->id, 'status' => ReviewStatus::Completed, 'compliance_percentage' => 60]);
    Review::factory()->create(['course_id' => $third->id, 'review_stage_id' => $closedStage->id, 'status' => ReviewStatus::Pending]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard', ['period' => $period->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('scope', 'all')
            ->where('totals.courses', 3)
            ->where('totals.completed', 2)
            ->where('totals.overdue', 1)
            ->where('totals.pending', 0)
            ->where('totals.average_compliance', 75)
            ->where('stages.0.overdue', 1)
            ->where('byCampus.0.label', 'Nueva Cajamarca')
            ->where('byCampus.0.average', 75)
            ->where('reviewers.0.overdue', 1));
});

test('reviewers only see indicators of their own courses', function () {
    $period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $reviewer = User::factory()->reviewer()->create();
    Course::factory()->reviewedBy($reviewer)->create(['academic_period_id' => $period->id]);
    Course::factory()->count(2)->create(['academic_period_id' => $period->id]);

    $this->actingAs($reviewer)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('scope', 'mine')
            ->where('totals.courses', 1)
            ->where('reviewers', []));
});

test('criteria are ranked from the least complied using the snapshotted scale', function () {
    $period = AcademicPeriod::factory()->create(['status' => AcademicPeriodStatus::Active]);
    $course = Course::factory()->create(['academic_period_id' => $period->id]);
    $review = Review::factory()->create(['course_id' => $course->id, 'status' => ReviewStatus::Completed, 'compliance_percentage' => 50]);
    $scale = [['label' => 'Nunca', 'value' => 0], ['label' => 'Siempre', 'value' => 4]];

    ReviewItem::factory()->for($review)->create(['criterion_code' => 'R1', 'final_value' => 4, 'scale_snapshot' => $scale]);
    ReviewItem::factory()->for($review)->create(['criterion_code' => 'LECTURAS', 'final_value' => 0, 'scale_snapshot' => $scale]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard', ['period' => $period->id]))
        ->assertInertia(fn ($page) => $page
            ->where('criteria.0.code', 'LECTURAS')
            ->where('criteria.0.average', 0)
            ->where('criteria.0.below_max', 1)
            ->where('criteria.1.code', 'R1')
            ->where('criteria.1.average', 100));
});
