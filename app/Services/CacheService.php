<?php

namespace App\Services;

use App\Models\Setting;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Centralized caching service designed for Redis in production with safe
 * fallback when cache infrastructure is unavailable or using file/array drivers.
 */
class CacheService
{
    public const KEY_SETTINGS_MAP = 'sms:v1:settings:map';
    public const KEY_SETTINGS_ALL = 'sms:v1:settings:all';
    public const KEY_PUBLIC_EVENTS = 'sms:v1:public:recent_events';
    public const KEY_PUBLIC_NOTICES = 'sms:v1:public:recent_notices';

    /**
     * Retrieve an item from cache or compute and store it with a bounded TTL.
     *
     * @param  string   $key
     * @param  int      $ttlSeconds
     * @param  Closure  $callback
     * @return mixed
     */
    public function remember(string $key, int $ttlSeconds, Closure $callback)
    {
        $ttl = max(1, $ttlSeconds);

        try {
            return Cache::remember($key, $ttl, function () use ($key, $callback) {
                if (app()->bound(TracingService::class)) {
                    return app(TracingService::class)->span('cache.miss', $callback, ['cache.key' => $key]);
                }
                return $callback();
            });
        } catch (Throwable $e) {
            Log::warning('CacheService read/write failed; falling back to origin', [
                'cache_key' => $key,
                'error' => $e->getMessage(),
            ]);

            return $callback();
        }
    }

    /**
     * Forget one or more cache keys safely.
     */
    public function forget(string ...$keys): void
    {
        foreach ($keys as $key) {
            try {
                Cache::forget($key);
            } catch (Throwable $e) {
                Log::warning('CacheService forget failed', [
                    'cache_key' => $key,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Return all settings as a key => value associative array (cached).
     *
     * @return array<string, mixed>
     */
    public function getSettingsMap(): array
    {
        $ttl = (int) config('cache.ttls.settings', 600);

        return $this->remember(self::KEY_SETTINGS_MAP, $ttl, function (): array {
            return Setting::query()->pluck('description', 'type')->toArray();
        });
    }

    /**
     * Return all Setting models cached for repository/admin consumers.
     */
    public function getSettingsCollection(): Collection
    {
        $ttl = (int) config('cache.ttls.settings', 600);

        return $this->remember(self::KEY_SETTINGS_ALL, $ttl, function (): Collection {
            return Setting::query()->get();
        });
    }

    /**
     * Invalidate all cached settings representations.
     */
    public function forgetSettings(): void
    {
        $this->forget(self::KEY_SETTINGS_MAP, self::KEY_SETTINGS_ALL);
    }

    /**
     * Invalidate cached public landing portal lists (events & notices).
     */
    public function forgetPublicContent(): void
    {
        $this->forget(self::KEY_PUBLIC_EVENTS, self::KEY_PUBLIC_NOTICES);
    }

    /**
     * Bump a namespace version key to invalidate groups of related keys
     * without requiring cache store tag support (works on Redis, file, array).
     */
    public function getNamespaceVersion(string $namespace): int
    {
        $versionKey = 'sms:v1:ns:' . $namespace;

        try {
            $ver = Cache::get($versionKey);
            if (!is_int($ver) && !ctype_digit((string) $ver)) {
                Cache::forever($versionKey, 1);
                return 1;
            }
            return (int) $ver;
        } catch (Throwable $e) {
            return 1;
        }
    }

    public function bumpNamespaceVersion(string $namespace): void
    {
        $versionKey = 'sms:v1:ns:' . $namespace;

        try {
            $next = $this->getNamespaceVersion($namespace) + 1;
            Cache::forever($versionKey, $next);
        } catch (Throwable $e) {
            Log::warning('CacheService namespace bump failed', [
                'namespace' => $namespace,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
