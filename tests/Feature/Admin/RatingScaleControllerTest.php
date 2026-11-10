<?php

use App\Models\Criterion;
use App\Models\RatingScale;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('administrators can register a rating scale with its options', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.rating-scales.store'), [
            'name' => 'Cumplimiento',
            'is_active' => '1',
            'options' => [
                ['id' => '', 'label' => 'No cumple', 'value' => '0'],
                ['id' => '', 'label' => 'Cumple', 'value' => '2'],
            ],
        ])
        ->assertRedirect(route('admin.rating-scales.index'));

    $scale = RatingScale::query()->where('name', 'Cumplimiento')->sole();

    expect($scale->options()->pluck('value', 'label')->all())->toBe(['No cumple' => 0.0, 'Cumple' => 2.0]);
});

test('a rating scale needs at least two options with distinct values', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.rating-scales.store'), [
            'name' => 'Cumplimiento',
            'is_active' => '1',
            'options' => [
                ['label' => 'No cumple', 'value' => '1'],
                ['label' => 'Cumple', 'value' => '1'],
            ],
        ])
        ->assertSessionHasErrors(['options.0.value']);

    $this->actingAs($this->admin)
        ->post(route('admin.rating-scales.store'), [
            'name' => 'Cumplimiento',
            'is_active' => '1',
            'options' => [['label' => 'Cumple', 'value' => '1']],
        ])
        ->assertSessionHasErrors(['options']);
});

test('updating a scale keeps, swaps, adds and removes options', function () {
    $scale = RatingScale::factory()->create();
    $no = $scale->options()->create(['label' => 'No', 'value' => 0, 'sort_order' => 0]);
    $yes = $scale->options()->create(['label' => 'Sí', 'value' => 1, 'sort_order' => 1]);
    $removed = $scale->options()->create(['label' => 'Tal vez', 'value' => 2, 'sort_order' => 2]);

    $this->actingAs($this->admin)
        ->put(route('admin.rating-scales.update', $scale), [
            'name' => $scale->name,
            'is_active' => '1',
            'options' => [
                ['id' => $no->id, 'label' => 'No', 'value' => '1'],
                ['id' => $yes->id, 'label' => 'Sí', 'value' => '0'],
                ['id' => '', 'label' => 'Excelente', 'value' => '4'],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect($no->fresh()->value)->toBe(1.0)
        ->and($yes->fresh()->value)->toBe(0.0)
        ->and($removed->fresh())->toBeNull()
        ->and($scale->options()->count())->toBe(3);
});

test('a scale cannot receive options that belong to another scale', function () {
    $scale = RatingScale::factory()->create();
    $foreign = RatingScale::factory()->create()->options()->create(['label' => 'Ajena', 'value' => 0]);

    $this->actingAs($this->admin)
        ->put(route('admin.rating-scales.update', $scale), [
            'name' => $scale->name,
            'is_active' => '1',
            'options' => [
                ['id' => $foreign->id, 'label' => 'Ajena', 'value' => '0'],
                ['id' => '', 'label' => 'Otra', 'value' => '1'],
            ],
        ])
        ->assertSessionHasErrors(['options.0.id']);
});

test('a scale used by criteria cannot be deleted', function () {
    $scale = RatingScale::factory()->create();
    Criterion::factory()->create(['rating_scale_id' => $scale->id]);

    $this->actingAs($this->admin)->delete(route('admin.rating-scales.destroy', $scale));

    $this->assertModelExists($scale);
});
