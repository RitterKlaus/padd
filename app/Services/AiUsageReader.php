<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiUsageReader
{
    /**
     * How long the usage is cached in seconds.
     */
    private const CACHE_SECONDS = 60;

    /**
     * Read how much of the user's AI quota is left, if the service reports a limit.
     *
     * Only OpenRouter reports a quota (GET /key). Other services return null.
     * The free requests are shown when the first model is a free one.
     *
     * @return array{kind: 'requests'|'credits', used: float, limit: float, remaining: float, resetsAt: string|null}|null
     */
    public function read(User $user): ?array
    {
        if (! $user->hasAiSettings()) {
            return null;
        }

        return Cache::remember($this->cacheKey($user), self::CACHE_SECONDS, fn (): ?array => $this->fetch($user));
    }

    /**
     * Forget the cached usage so the next read is current.
     */
    public function forget(User $user): void
    {
        Cache::forget($this->cacheKey($user));
    }

    /**
     * Fetch the key information from the service and normalize it.
     *
     * @return array{kind: 'requests'|'credits', used: float, limit: float, remaining: float, resetsAt: string|null}|null
     */
    private function fetch(User $user): ?array
    {
        try {
            $response = Http::withToken($user->ai_api_key)
                ->acceptJson()
                ->timeout(10)
                ->get(rtrim($user->ai_url, '/').'/key');
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $key = $response->json('data');

        if (! is_array($key)) {
            return null;
        }

        $freeRequests = $key['free_model_daily_requests'] ?? null;

        if (Str::endsWith($user->aiModels()[0], ':free') && $this->hasNumbers($freeRequests, ['used', 'limit', 'remaining'])) {
            return $this->usage('requests', $freeRequests['used'], $freeRequests['limit'], $freeRequests['remaining'], null);
        }

        $budget = $key['effective_budget'] ?? null;

        if ($this->hasNumbers($budget, ['spend_usd', 'limit_usd', 'remaining_usd'])) {
            return $this->usage('credits', $budget['spend_usd'], $budget['limit_usd'], $budget['remaining_usd'], $budget['resets_at'] ?? null);
        }

        if ($this->hasNumbers($key, ['limit', 'limit_remaining'])) {
            return $this->usage('credits', $key['limit'] - $key['limit_remaining'], $key['limit'], $key['limit_remaining'], null);
        }

        return null;
    }

    /**
     * Determine whether all given fields of the value are numbers.
     *
     * @param  array<int, string>  $fields
     */
    private function hasNumbers(mixed $value, array $fields): bool
    {
        if (! is_array($value)) {
            return false;
        }

        foreach ($fields as $field) {
            if (! is_int($value[$field] ?? null) && ! is_float($value[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Build the normalized usage.
     *
     * @param  'requests'|'credits'  $kind
     * @return array{kind: 'requests'|'credits', used: float, limit: float, remaining: float, resetsAt: string|null}|null
     */
    private function usage(string $kind, int|float $used, int|float $limit, int|float $remaining, mixed $resetsAt): ?array
    {
        if ($limit <= 0) {
            return null;
        }

        return [
            'kind' => $kind,
            'used' => (float) $used,
            'limit' => (float) $limit,
            'remaining' => (float) max(0, $remaining),
            'resetsAt' => is_string($resetsAt) ? $resetsAt : null,
        ];
    }

    /**
     * Get the cache key of the user's usage.
     */
    private function cacheKey(User $user): string
    {
        return "ai-usage:{$user->id}";
    }
}
