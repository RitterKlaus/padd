<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;

const KEY_URL = 'https://ai.example.com/api/v1/key';

/**
 * Build a key response of OpenRouter with the given fields.
 *
 * @param  array<string, mixed>  $fields
 * @return array{data: array<string, mixed>}
 */
function openRouterKey(array $fields = []): array
{
    return ['data' => [
        'limit' => null,
        'limit_remaining' => null,
        'effective_budget' => null,
        'free_model_daily_requests' => ['used' => 12, 'limit' => 50, 'remaining' => 38],
        ...$fields,
    ]];
}

test('guests are redirected to the login page', function () {
    $this->get(route('handouts.enhance.usage'))->assertRedirect(route('login'));
});

test('users without AI settings get no usage', function () {
    Http::preventStrayRequests();

    $this->actingAs(User::factory()->create())
        ->getJson(route('handouts.enhance.usage'))
        ->assertOk()
        ->assertExactJson(['usage' => null]);

    Http::assertNothingSent();
});

test('free models show the free requests left today', function () {
    Http::preventStrayRequests();
    Http::fake([KEY_URL => Http::response(openRouterKey())]);

    $this->actingAs(User::factory()->withAiSettings()->create(['ai_model' => 'example/model:free, paid/model']))
        ->getJson(route('handouts.enhance.usage'))
        ->assertExactJson(['usage' => [
            'kind' => 'requests', 'used' => 12, 'limit' => 50, 'remaining' => 38, 'resetsAt' => null,
        ]]);

    Http::assertSent(fn ($request) => $request->url() === KEY_URL
        && $request->hasHeader('Authorization', 'Bearer secret-api-key'));
});

test('paid models show the budget left', function () {
    Http::preventStrayRequests();
    Http::fake([KEY_URL => Http::response(openRouterKey([
        'limit' => 100,
        'limit_remaining' => 74.5,
        'effective_budget' => [
            'limit_usd' => 50, 'spend_usd' => 32.5, 'remaining_usd' => 17.5, 'resets_at' => '2026-12-07T00:00:00.000Z',
        ],
    ]))]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->getJson(route('handouts.enhance.usage'))
        ->assertExactJson(['usage' => [
            'kind' => 'credits', 'used' => 32.5, 'limit' => 50, 'remaining' => 17.5, 'resetsAt' => '2026-12-07T00:00:00.000Z',
        ]]);
});

test('paid models fall back to the limit of the key', function () {
    Http::preventStrayRequests();
    Http::fake([KEY_URL => Http::response(openRouterKey(['limit' => 20, 'limit_remaining' => 5]))]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->getJson(route('handouts.enhance.usage'))
        ->assertExactJson(['usage' => [
            'kind' => 'credits', 'used' => 15, 'limit' => 20, 'remaining' => 5, 'resetsAt' => null,
        ]]);
});

test('paid models without a limit get no usage', function () {
    Http::preventStrayRequests();
    Http::fake([KEY_URL => Http::response(openRouterKey())]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->getJson(route('handouts.enhance.usage'))
        ->assertExactJson(['usage' => null]);
});

test('services without a key endpoint get no usage', function () {
    Http::preventStrayRequests();
    Http::fake([KEY_URL => Http::response(['error' => 'Not found'], 404)]);

    $this->actingAs(User::factory()->withAiSettings()->create())
        ->getJson(route('handouts.enhance.usage'))
        ->assertExactJson(['usage' => null]);
});

test('the usage is cached', function () {
    Http::preventStrayRequests();
    Http::fake([KEY_URL => Http::response(openRouterKey())]);
    $user = User::factory()->withAiSettings()->create(['ai_model' => 'example/model:free']);

    $this->actingAs($user)->getJson(route('handouts.enhance.usage'))->assertOk();
    $this->getJson(route('handouts.enhance.usage'))->assertOk();

    Http::assertSentCount(1);
});
