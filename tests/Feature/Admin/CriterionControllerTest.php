<?php

use App\Enums\VerificationMode;
use App\Models\AuditLog;
use App\Models\Criterion;
use App\Models\CriterionCategory;
use App\Models\RatingScale;
use App\Models\ReviewStage;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->category = CriterionCategory::factory()->create();
    $this->scale = RatingScale::factory()->create();
});

function criterionPayload(array $overrides = []): array
{
    return [
        'criterion_category_id' => test()->category->id,
        'rating_scale_id' => test()->scale->id,
        'code' => 'r5',
        'name' => 'Recursos (R5)',
        'description' => 'Publica el cronograma de actividades.',
        'weight' => '1.5',
        'verification_mode' => VerificationMode::Manual->value,
        'compliance_conditions' => null,
        'required_evidence' => null,
        'is_required' => '1',
        'is_active' => '1',
        ...$overrides,
    ];
}

test('administrators can register a criterion at the end of the instrument', function () {
    Criterion::factory()->create(['sort_order' => 9]);

    $this->actingAs($this->admin)
        ->post(route('admin.criteria.store'), criterionPayload())
        ->assertRedirect(route('admin.criteria.index'));

    $criterion = Criterion::query()->where('code', 'R5')->sole();

    expect($criterion->sort_order)->toBe(10)
        ->and($criterion->weight)->toBe(1.5)
        ->and(AuditLog::query()->where('event', 'created')->whereMorphedTo('auditable', $criterion)->exists())->toBeTrue();
});

test('a criterion cannot use an inactive rating scale', function () {
    $inactive = RatingScale::factory()->create(['is_active' => false]);

    $this->actingAs($this->admin)
        ->post(route('admin.criteria.store'), criterionPayload(['rating_scale_id' => $inactive->id]))
        ->assertSessionHasErrors(['rating_scale_id']);
});

test('a criterion keeps its inactive scale when it is edited', function () {
    $criterion = Criterion::factory()->create(['rating_scale_id' => $this->scale->id]);
    $this->scale->update(['is_active' => false]);

    $this->actingAs($this->admin)
        ->put(route('admin.criteria.update', $criterion), criterionPayload(['code' => $criterion->code, 'name' => 'Nuevo nombre']))
        ->assertSessionHasNoErrors();

    expect($criterion->fresh()->name)->toBe('Nuevo nombre');
});

test('criterion codes are unique even against deleted criteria', function () {
    Criterion::factory()->create(['code' => 'R5'])->delete();

    $this->actingAs($this->admin)
        ->post(route('admin.criteria.store'), criterionPayload())
        ->assertSessionHasErrors(['code']);
});

test('administrators can deactivate and reactivate a criterion', function () {
    $criterion = Criterion::factory()->create(['is_active' => true]);

    $this->actingAs($this->admin)->patch(route('admin.criteria.toggle', $criterion));
    expect($criterion->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->patch(route('admin.criteria.toggle', $criterion));
    expect($criterion->fresh()->is_active)->toBeTrue();
});

test('moving a criterion swaps it with its neighbour in the same category', function () {
    $first = Criterion::factory()->for($this->category, 'category')->create(['sort_order' => 1]);
    $second = Criterion::factory()->for($this->category, 'category')->create(['sort_order' => 2]);
    $otherCategory = Criterion::factory()->create(['sort_order' => 1]);

    $this->actingAs($this->admin)
        ->patch(route('admin.criteria.move', $second), ['direction' => 'up'])
        ->assertRedirect();

    expect($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2)
        ->and($otherCategory->fresh()->sort_order)->toBe(1);
});

test('deleting a criterion soft deletes it and removes it from every stage', function () {
    $criterion = Criterion::factory()->create();
    $stage = ReviewStage::factory()->create();
    $stage->criteria()->attach($criterion);

    $this->actingAs($this->admin)
        ->delete(route('admin.criteria.destroy', $criterion))
        ->assertRedirect(route('admin.criteria.index'));

    $this->assertSoftDeleted($criterion);
    expect($stage->criteria()->count())->toBe(0);
});
