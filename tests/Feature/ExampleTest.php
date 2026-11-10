<?php

use App\Models\User;

test('guests visiting the home page are sent to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('authenticated users visiting the home page are sent to the dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
