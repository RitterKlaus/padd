<?php

use App\Models\Handout;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->put(route('handouts.visibility.update', Handout::factory()->create()))
        ->assertRedirect(route('login'));
});

test('users can list a handout on the PADD and remove it again', function () {
    $handout = Handout::factory()->create();
    $other = Handout::factory()->for($handout->user)->create(['is_visible' => true]);

    $this->actingAs($handout->user)
        ->put(route('handouts.visibility.update', $handout))
        ->assertRedirect(route('handouts.index'));

    expect($handout->refresh()->is_visible)->toBeTrue()
        ->and($other->refresh()->is_visible)->toBeTrue();

    $this->delete(route('handouts.visibility.destroy', $handout))
        ->assertRedirect(route('handouts.index'));

    expect($handout->refresh()->is_visible)->toBeFalse()
        ->and($other->refresh()->is_visible)->toBeTrue();
});

test('other users cannot change the visibility', function () {
    $listed = Handout::factory()->create(['is_visible' => true]);
    $hidden = Handout::factory()->create();

    $this->actingAs(User::factory()->create());

    $this->delete(route('handouts.visibility.destroy', $listed))->assertNotFound();
    $this->put(route('handouts.visibility.update', $hidden))->assertNotFound();

    expect($listed->refresh()->is_visible)->toBeTrue()
        ->and($hidden->refresh()->is_visible)->toBeFalse();
});
