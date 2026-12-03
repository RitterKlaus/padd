<?php

use App\Models\Handout;
use App\Models\Starship;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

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

test('the dashboard shows the number of own handouts', function () {
    $user = User::factory()->has(Handout::factory(2))->create();
    Handout::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('handoutCount', 2));
});

test('the dashboard shows the number of own starships', function () {
    $user = User::factory()->create();
    Starship::factory()->for($user)->count(3)->create();
    Starship::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('starshipCount', 3));
});
