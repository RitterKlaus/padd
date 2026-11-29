<?php

use App\Models\Starship;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->put(route('starships.visibility.update', Starship::factory()->create()))
        ->assertRedirect(route('login'));
});

test('new starships are not listed on the PADD', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('starships.store'), [
        'name' => 'U.S.S. Enterprise', 'space_frame' => 'Constitution',
        'engines' => 9, 'computers' => 8, 'weapons' => 9, 'structure' => 8, 'sensors' => 9, 'communications' => 8,
        'command' => 3, 'security' => 2, 'science' => 3, 'conn' => 2, 'engineering' => 3, 'medicine' => 2,
        'scale' => 4, 'power' => 7, 'shields' => 9, 'resistance' => 3,
    ]);

    expect($user->starships()->sole()->is_visible)->toBeFalse();
});

test('users can list a starship on the PADD and hide it again', function () {
    $starship = Starship::factory()->create();
    $other = Starship::factory()->for($starship->user)->create();

    $this->actingAs($starship->user)
        ->put(route('starships.visibility.update', $starship))
        ->assertRedirect(route('starships.index'));

    expect($starship->refresh()->is_visible)->toBeTrue()
        ->and($other->refresh()->is_visible)->toBeFalse();

    $this->delete(route('starships.visibility.destroy', $starship))
        ->assertRedirect(route('starships.index'));

    expect($starship->refresh()->is_visible)->toBeFalse();
});

test('other users cannot change the visibility', function () {
    $listed = Starship::factory()->create(['is_visible' => true]);
    $hidden = Starship::factory()->create();

    $this->actingAs(User::factory()->create());

    $this->delete(route('starships.visibility.destroy', $listed))->assertNotFound();
    $this->put(route('starships.visibility.update', $hidden))->assertNotFound();

    expect($listed->refresh()->is_visible)->toBeTrue()
        ->and($hidden->refresh()->is_visible)->toBeFalse();
});
