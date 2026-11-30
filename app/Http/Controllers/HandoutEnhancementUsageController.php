<?php

namespace App\Http\Controllers;

use App\Services\AiUsageReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HandoutEnhancementUsageController extends Controller
{
    /**
     * Show how much of the user's AI quota is left.
     */
    public function __invoke(Request $request, AiUsageReader $reader): JsonResponse
    {
        return response()->json(['usage' => $reader->read($request->user())]);
    }
}
