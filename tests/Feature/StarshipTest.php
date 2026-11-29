<?php

use App\Models\Starship;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $override
 * @return array<string, mixed>
 */
function starshipData(array $override = []): array
{
    return [
        'name' => 'U.S.S. Enterprise',
        'space_frame' => 'Constitution',
        'engines' => 9, 'computers' => 8, 'weapons' => 9, 'structure' => 8, 'sensors' => 9, 'communications' => 8,
        'command' => 3, 'security' => 2, 'science' => 3, 'conn' => 2, 'engineering' => 3, 'medicine' => 2,
        'scale' => 4, 'power' => 7, 'shields' => 9, 'resistance' => 3,
        ...$override,
    ];
}

test('guests are redirected to the login page', function () {
    $this->get(route('starships.index'))->assertRedirect(route('login'));
});

test('users only see their own starships sorted by name', function () {
    $user = User::factory()->create();
    $second = Starship::factory()->for($user)->create(['name' => 'Voyager']);
    $first = Starship::factory()->for($user)->create(['name' => 'Defiant']);
    Starship::factory()->create(['name' => 'Foreign']);

    $this->actingAs($user)
        ->get(route('starships.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('starships/Index')
            ->where('starships', [
                [...$first->only(Starship::STATS), 'is_visible' => false],
                [...$second->only(Starship::STATS), 'is_visible' => false],
            ]));
});

test('users can open the form for a new starship', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('starships.create'))
        ->assertInertia(fn (Assert $page) => $page->component('starships/Create'));
});

test('users can create a starship', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('starships.store'), starshipData(['engines' => '0', 'communications' => '20', 'command' => '0', 'medicine' => '10', 'scale' => '1', 'power' => '50', 'shields' => '30', 'resistance' => '0']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('starships.index'));

    expect($user->starships()->sole()->only(array_keys(starshipData())))
        ->toBe(starshipData(['engines' => 0, 'communications' => 20, 'command' => 0, 'medicine' => 10, 'scale' => 1, 'power' => 50, 'shields' => 30, 'resistance' => 0]));
});

test('users can edit their own starship', function () {
    $starship = Starship::factory()->create();

    $this->actingAs($starship->user)
        ->get(route('starships.edit', $starship))
        ->assertInertia(fn (Assert $page) => $page
            ->component('starships/Edit')
            ->where('starship', $starship->only(Starship::STATS)));

    $this->put(route('starships.update', $starship), starshipData(['scale' => 20, 'power' => 0, 'shields' => 0, 'resistance' => 20]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('starships.index'));

    expect($starship->refresh()->only(array_keys(starshipData())))
        ->toBe(starshipData(['scale' => 20, 'power' => 0, 'shields' => 0, 'resistance' => 20]));
});

test('users can delete their own starship', function () {
    $starship = Starship::factory()->create();

    $this->actingAs($starship->user)
        ->delete(route('starships.destroy', $starship))
        ->assertRedirect(route('starships.index'));

    $this->assertModelMissing($starship);
});

test('other users, including the admin, cannot access a starship', function (int $userId) {
    $starship = Starship::factory()->for(User::factory()->state(['id' => 10]))->create();

    $this->actingAs(User::factory()->create(['id' => $userId]));

    $this->get(route('starships.edit', $starship))->assertNotFound();
    $this->put(route('starships.update', $starship), starshipData())->assertNotFound();
    $this->delete(route('starships.destroy', $starship))->assertNotFound();

    $this->assertDatabaseHas('starships', $starship->only(['id', 'user_id', ...array_keys(starshipData())]));
})->with([2, User::ADMIN_ID]);

test('invalid starships are rejected', function (array $override, string $field, string $message) {
    app()->setLocale('en');

    $starship = Starship::factory()->create();

    $this->actingAs($starship->user);

    $this->post(route('starships.store'), starshipData($override))->assertSessionHasErrors([$field => $message]);
    $this->put(route('starships.update', $starship), starshipData($override))->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseCount('starships', 1);
    $this->assertDatabaseHas('starships', $starship->only(['id', 'name', 'scale']));
})->with([
    'missing name' => [['name' => ''], 'name', 'The name field is required.'],
    'long name' => [['name' => str_repeat('a', 256)], 'name', 'The name field must not be greater than 255 characters.'],
    'missing space frame' => [['space_frame' => ''], 'space_frame', 'The space frame field is required.'],
    'long space frame' => [['space_frame' => str_repeat('a', 256)], 'space_frame', 'The space frame field must not be greater than 255 characters.'],
    'missing scale' => [['scale' => ''], 'scale', 'The scale field is required.'],
    'decimal power' => [['power' => '1.5'], 'power', 'The power field must be an integer.'],
    'missing system' => [['sensors' => ''], 'sensors', 'The sensors field is required.'],
    'negative system' => [['engines' => -1], 'engines', 'The engines field must be at least 0.'],
    'system too large' => [['communications' => 21], 'communications', 'The communications field must not be greater than 20.'],
    'missing department' => [['conn' => ''], 'conn', 'The conn field is required.'],
    'negative department' => [['command' => -1], 'command', 'The command field must be at least 0.'],
    'department too large' => [['medicine' => 11], 'medicine', 'The medicine field must not be greater than 10.'],
    'scale too small' => [['scale' => 0], 'scale', 'The scale field must be at least 1.'],
    'scale too large' => [['scale' => 21], 'scale', 'The scale field must not be greater than 20.'],
    'negative power' => [['power' => -1], 'power', 'The power field must be at least 0.'],
    'power too large' => [['power' => 51], 'power', 'The power field must not be greater than 50.'],
    'negative shields' => [['shields' => -1], 'shields', 'The shields field must be at least 0.'],
    'shields too large' => [['shields' => 31], 'shields', 'The shields field must not be greater than 30.'],
    'missing resistance' => [['resistance' => ''], 'resistance', 'The resistance field is required.'],
    'negative resistance' => [['resistance' => -1], 'resistance', 'The resistance field must be at least 0.'],
    'resistance too large' => [['resistance' => 21], 'resistance', 'The resistance field must not be greater than 20.'],
]);

test('starships are deleted together with their user', function () {
    $starship = Starship::factory()->create();

    $starship->user->delete();

    $this->assertModelMissing($starship);
});
