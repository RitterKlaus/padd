<?php

namespace App\Http\Controllers;

use App\Exceptions\AiServiceException;
use App\Http\Requests\HandoutEnhancementRequest;
use App\Services\AiUsageReader;
use App\Services\StarfleetStyleEnhancer;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class HandoutEnhancementController extends Controller
{
    /**
     * Rewrite the handout text in the style of Starfleet.
     */
    public function __invoke(HandoutEnhancementRequest $request, StarfleetStyleEnhancer $enhancer, AiUsageReader $usageReader): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasAiSettings()) {
            throw ValidationException::withMessages([
                'body' => __('Please set up the AI service in your profile settings.'),
            ]);
        }

        try {
            $enhancement = $enhancer->enhance($user, $request->validated('body'));
        } catch (AiServiceException $exception) {
            throw ValidationException::withMessages(['body' => $exception->getMessage()]);
        }

        $usageReader->forget($user);

        return response()->json($enhancement);
    }
}
