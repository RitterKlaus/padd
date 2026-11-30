<?php

namespace App\Services;

use App\Exceptions\AiServiceException;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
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
     * The status codes after which the next model is tried: out of credits and rate limited.
     */
    private const RETRYABLE_STATUSES = [402, 429];

    /**
     * Rewrite the text in the style of Starfleet with the user's AI service.
     *
     * The models are tried in the given order. When a model is out of credits
     * or rate limited, the next one is tried.
     *
     * @return array{text: string, model: string}
     *
     * @throws AiServiceException
     */
    public function enhance(User $user, string $text): array
    {
        foreach ($user->aiModels() as $model) {
            $response = $this->request($user, $model, $text);

            if (in_array($response->status(), self::RETRYABLE_STATUSES, true)) {
                continue;
            }

            if ($response->failed()) {
                throw new AiServiceException(__('The AI service answered with error :status.', ['status' => $response->status()]));
            }

            $enhancedText = trim((string) $response->json('choices.0.message.content'));

            if ($enhancedText === '') {
                throw new AiServiceException(__('The AI service did not return any text.'));
            }

            return ['text' => $enhancedText, 'model' => $model];
        }

        throw new AiServiceException(__('None of your models is available at the moment. They are out of credits or rate limited.'));
    }

    /**
     * Send the text to one model of the AI service.
     *
     * @throws AiServiceException
     */
    private function request(User $user, string $model, string $text): Response
    {
        try {
            return Http::withToken($user->ai_api_key)
                ->acceptJson()
                ->timeout(60)
                ->post(rtrim($user->ai_url, '/').'/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => self::PROMPT],
                        ['role' => 'user', 'content' => $text],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new AiServiceException(__('The AI service could not be reached.'), previous: $exception);
        }
    }
}
