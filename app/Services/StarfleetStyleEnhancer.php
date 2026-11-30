<?php

namespace App\Services;

use App\Exceptions\AiServiceException;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class StarfleetStyleEnhancer
{
    /**
     * The instructions sent to the AI service.
     */
    public const PROMPT = <<<'PROMPT'
        You are a communications officer of Starfleet. Rewrite the handout text given by the user so that it reads like an official Starfleet document from Star Trek: precise, formal and in-universe, using fitting Starfleet terminology (stardates, departments, ranks, ship systems) where it suits the content.

        Rules:
        - Keep all facts, names, numbers and the meaning of the original text. Do not invent new plot facts.
        - Answer in the same language as the original text.
        - Keep the formatting markup exactly: lines starting with "- " are list items, a line with "----" is a separator bar, "[image]" marks the position of an image. Do not use any other markup such as Markdown.
        - The result must not be longer than 3000 characters.
        - Return only the rewritten text, without explanations, quotes or introductions.
        PROMPT;

    /**
     * Rewrite the text in the style of Starfleet with the user's AI service.
     *
     * @throws AiServiceException
     */
    public function enhance(User $user, string $text): string
    {
        try {
            $response = Http::withToken($user->ai_api_key)
                ->acceptJson()
                ->timeout(60)
                ->post(rtrim($user->ai_url, '/').'/chat/completions', [
                    'model' => $user->ai_model,
                    'messages' => [
                        ['role' => 'system', 'content' => self::PROMPT],
                        ['role' => 'user', 'content' => $text],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new AiServiceException(__('The AI service could not be reached.'), previous: $exception);
        }

        if ($response->failed()) {
            throw new AiServiceException(__('The AI service answered with error :status.', ['status' => $response->status()]));
        }

        $enhancedText = trim((string) $response->json('choices.0.message.content'));

        if ($enhancedText === '') {
            throw new AiServiceException(__('The AI service did not return any text.'));
        }

        return $enhancedText;
    }
}
