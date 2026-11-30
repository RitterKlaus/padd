<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AiSettingsUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AiSettingsController extends Controller
{
    /**
     * Update the user's AI service settings.
     */
    public function update(AiSettingsUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->ai_url = $request->validated('ai_url');
        $user->ai_model = $request->validated('ai_model');

        if ($request->filled('ai_api_key')) {
            $user->ai_api_key = $request->validated('ai_api_key');
        } elseif ($request->boolean('remove_ai_api_key')) {
            $user->ai_api_key = null;
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('AI settings updated.')]);

        return to_route('profile.edit');
    }
}
