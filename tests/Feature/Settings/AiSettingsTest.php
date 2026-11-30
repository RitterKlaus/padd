<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->patch(route('ai-settings.update'))->assertRedirect(route('login'));
});

test('users can save the AI settings with an encrypted API key', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('ai-settings.update'), [
            'ai_url' => 'https://openrouter.ai/api/v1',
            'ai_model' => 'openai/gpt-4o-mini',
            'ai_api_key' => 'sk-or-secret',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->ai_url)->toBe('https://openrouter.ai/api/v1')
        ->and($user->ai_model)->toBe('openai/gpt-4o-mini')
        ->and($user->ai_api_key)->toBe('sk-or-secret')
        ->and(DB::table('users')->where('id', $user->id)->value('ai_api_key'))
        ->not->toContain('sk-or-secret');
});

test('several models are saved as a clean comma-separated list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('ai-settings.update'), ['ai_model' => ' openai/gpt-4o ,, meta-llama/llama-3.3-70b-instruct:free, '])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->ai_model)->toBe('openai/gpt-4o, meta-llama/llama-3.3-70b-instruct:free')
        ->and($user->aiModels())->toBe(['openai/gpt-4o', 'meta-llama/llama-3.3-70b-instruct:free']);
});

test('an empty API key keeps the saved key', function () {
    $user = User::factory()->withAiSettings()->create();

    $this->actingAs($user)
        ->patch(route('ai-settings.update'), [
            'ai_url' => 'https://other.example.com/v1',
            'ai_model' => 'other/model',
            'ai_api_key' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->ai_api_key)->toBe('secret-api-key')
        ->and($user->ai_url)->toBe('https://other.example.com/v1');
});

test('users can delete the saved API key', function () {
    $user = User::factory()->withAiSettings()->create();

    $this->actingAs($user)
        ->patch(route('ai-settings.update'), [
            'ai_url' => 'https://ai.example.com/api/v1',
            'ai_model' => 'example/model',
            'remove_ai_api_key' => 1,
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->ai_api_key)->toBeNull();
});

test('the URL must use https', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('ai-settings.update'), ['ai_url' => 'http://localhost:8080/v1'])
        ->assertSessionHasErrors(['ai_url' => 'The URL must be a valid https address.']);

    expect($user->refresh()->ai_url)->toBeNull();
});

test('the profile page shows the AI settings without the API key', function () {
    $user = User::factory()->withAiSettings()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Profile')
            ->where('aiSettings', [
                'url' => 'https://ai.example.com/api/v1',
                'model' => 'example/model',
                'hasApiKey' => true,
            ])
            ->missing('auth.user.ai_api_key'))
        ->assertDontSee('secret-api-key');
});
