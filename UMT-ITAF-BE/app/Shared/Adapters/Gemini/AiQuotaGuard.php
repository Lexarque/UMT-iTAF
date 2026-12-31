<?php

declare(strict_types=1);

namespace App\Shared\Adapters\Gemini;

use Illuminate\Support\Facades\Cache;

/**
 * Daily global call counter preventing unexpected AI API quota/billing spikes.
 * Uses Laravel's configured CACHE_STORE (database in local Docker, array in tests).
 */
final class AiQuotaGuard
{
    public function dailyLimit(): int
    {
        return max(0, (int) config('services.ai.daily_limit', 20));
    }

    public function usedToday(): int
    {
        return (int) Cache::get($this->dailyKey(), 0);
    }

    public function remainingToday(): int
    {
        return max(0, $this->dailyLimit() - $this->usedToday());
    }

    /**
     * Atomically reserves one call slot before hitting the external API.
     * Returns false when the daily cap has been reached.
     */
    public function consumeOneSlot(): bool
    {
        $limit = $this->dailyLimit();
        if ($limit <= 0) {
            return false;
        }

        $key = $this->dailyKey();
        $expiresAt = now()->endOfDay()->addHour();

        Cache::add($key, 0, $expiresAt);
        $current = (int) Cache::increment($key);

        if ($current > $limit) {
            Cache::decrement($key);

            return false;
        }

        return true;
    }

    /**
     * Releases a previously reserved slot when the request fails locally before
     * reaching the remote model (for example, missing key or disabled toggle).
     */
    public function releaseOneSlot(): void
    {
        $key = $this->dailyKey();
        if ((int) Cache::get($key, 0) > 0) {
            Cache::decrement($key);
        }
    }

    /**
     * @return array{enabled: bool, driver: string, model: string, daily_used: int, daily_limit: int, daily_remaining: int, max_output_tokens: int, cache_ttl_minutes: int}
     */
    public function status(): array
    {
        $limit = $this->dailyLimit();
        $used = $this->usedToday();

        return [
            'enabled' => (bool) config('services.ai.enabled', false)
                && filled(config('services.ai.key'))
                && (string) config('services.ai.driver', 'gemini') === 'gemini',
            'driver' => (string) config('services.ai.driver', 'gemini'),
            'model' => (string) config('services.ai.model', 'gemini-flash-lite-latest'),
            'daily_used' => $used,
            'daily_limit' => $limit,
            'daily_remaining' => max(0, $limit - $used),
            'max_output_tokens' => min(512, max(128, (int) config('services.ai.max_output_tokens', 300))),
            'cache_ttl_minutes' => max(1, (int) config('services.ai.cache_ttl_minutes', 60)),
        ];
    }

    private function dailyKey(): string
    {
        return 'ai:gemini:daily:'.now()->format('Y-m-d');
    }
}
