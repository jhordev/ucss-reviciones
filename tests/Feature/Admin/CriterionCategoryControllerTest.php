<?php

use App\Models\Criterion;
use App\Models\CriterionCategory;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('administrators can register a criterion category', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.criterion-categories.store'), ['code' => '2.3', 'name' => 'Interacción', 'sort_order' => 3])
        ->assertRedirect(route('admin.criterion-categories.index'));

    $this->assertDatabaseHas('criterion_categories', ['code' => '2.3', 'name' => 'Interacción']);
});

test('a category with criteria, even deleted ones, cannot be deleted', function () {
    $category = CriterionCategory::factory()->create();
    Criterion::factory()->for($category, 'category')->create()->delete();

    $this->actingAs($this->admin)->delete(route('admin.criterion-categories.destroy', $category));

    $this->assertModelExists($category);
});
