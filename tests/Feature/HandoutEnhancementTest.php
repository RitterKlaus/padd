<?php

use App\Models\User;
use App\Services\StarfleetStyleEnhancer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const COMPLETIONS_URL = 'https://ai.example.com/api/v1/chat/completions';

test('guests are redirected to the login page', function () {
    $this->post(route('handouts.enhance'), ['body' => 'Text'])->assertRedirect(route('login'));
});

test('the text is enhanced by the AI service of the user', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => Http::response([
        'choices' => [['message' => ['content' => "  Captain's log, stardate 47634.4.\n"]]],
    ])]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertOk()
        ->assertExactJson(['text' => "Captain's log, stardate 47634.4.", 'model' => 'example/model']);

    Http::assertSent(fn (Request $request) => $request->url() === COMPLETIONS_URL
        && $request->hasHeader('Authorization', 'Bearer secret-api-key')
        && $request['model'] === 'example/model'
        && $request['messages'] === [
            ['role' => 'system', 'content' => StarfleetStyleEnhancer::PROMPT],
            ['role' => 'user', 'content' => 'We arrived.'],
        ]);
});

test('the next model is tried when a model is out of credits or rate limited', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => fn (Request $request) => match ($request['model']) {
        'first/model' => Http::response(['error' => 'Insufficient credits'], 402),
        'second/model' => Http::response(['error' => 'Rate limited'], 429),
        'third/model' => Http::response(['choices' => [['message' => ['content' => 'Enhanced']]]]),
    }]);

    $this->actingAs(User::factory()->withAiSettings()->create(['ai_model' => 'first/model, second/model, third/model']))
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertOk()
        ->assertExactJson(['text' => 'Enhanced', 'model' => 'third/model']);

    Http::assertSentCount(3);
});

test('users are told when none of their models is available', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => Http::response(['error' => 'Rate limited'], 429)]);

    $this->actingAs(User::factory()->withAiSettings()->create(['ai_model' => 'first/model, second/model']))
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['body' => 'None of your models is available at the moment. They are out of credits or rate limited.']);

    Http::assertSentCount(2);
});

test('other errors do not try the next model', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => Http::response(['error' => 'Server error'], 500)]);

    $this->actingAs(User::factory()->withAiSettings()->create(['ai_model' => 'first/model, second/model']))
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['body' => 'The AI service answered with error 500.']);

    Http::assertSentCount(1);
});

test('a successful enhancement refreshes the cached usage', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => Http::response(['choices' => [['message' => ['content' => 'Enhanced']]]])]);
    $user = User::factory()->withAiSettings()->create();
    Cache::put("ai-usage:{$user->id}", ['kind' => 'requests'], 60);

    $this->actingAs($user)
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertOk();

    expect(Cache::has("ai-usage:{$user->id}"))->toBeFalse();
});

test('users without AI settings are asked to set them up', function () {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->create())
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['body' => 'Please set up the AI service in your profile settings.']);

    Http::assertNothingSent();
});

test('an error of the AI service is shown to the user', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => Http::response(['error' => 'Invalid key'], 401)]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['body' => 'The AI service answered with error 401.']);
});

test('an empty answer of the AI service is shown to the user', function () {
    Http::preventStrayRequests();
    Http::fake([COMPLETIONS_URL => Http::response(['choices' => []])]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->postJson(route('handouts.enhance'), ['body' => 'We arrived.'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['body' => 'The AI service did not return any text.']);
});

test('the text must not be longer than 3000 characters', function () {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->postJson(route('handouts.enhance'), ['body' => str_repeat('a', 3001)])
        ->assertJsonValidationErrors(['body' => 'The body field must not be greater than 3000 characters.']);

    Http::assertNothingSent();
});
