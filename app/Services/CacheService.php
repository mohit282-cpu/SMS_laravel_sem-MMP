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
    public const KEY_DASHBOARD_STATS = 'dashboard:statistics';
    public const KEY_DEPARTMENTS_ACTIVE = 'departments:active';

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
     * Stampede-safe cache lookup using an atomic lock when supported by the
     * active cache store (e.g. Redis). Falls back gracefully to remember().
     *
     * @param  string   $key
     * @param  int      $ttlSeconds
     * @param  Closure  $callback
     * @param  int      $lockSeconds
     * @param  int      $waitSeconds
     * @return mixed
     */
    public function rememberWithLock(
        string $key,
        int $ttlSeconds,
        Closure $callback,
        int $lockSeconds = 10,
        int $waitSeconds = 3
    ) {
        $ttl = max(1, $ttlSeconds);

        try {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }

            $store = Cache::getStore();
            if (method_exists($store, 'lock')) {
                $lock = Cache::lock('sms:lock:' . $key, max(1, $lockSeconds));
                try {
                    return $lock->block(max(1, $waitSeconds), function () use ($key, $ttl, $callback) {
                        $doubleCheck = Cache::get($key);
                        if ($doubleCheck !== null) {
                            return $doubleCheck;
                        }
                        $value = app()->bound(TracingService::class)
                            ? app(TracingService::class)->span('cache.miss', $callback, ['cache.key' => $key, 'cache.lock' => true])
                            : $callback();
                        Cache::put($key, $value, $ttl);
                        return $value;
                    });
                } catch (Throwable $lockError) {
                    // Lock contention or unsupported driver lock; compute via standard remember
                    return $this->remember($key, $ttl, $callback);
                }
            }
        } catch (Throwable $e) {
            Log::warning('CacheService locked lookup failed; falling back to origin', [
                'cache_key' => $key,
                'error' => $e->getMessage(),
            ]);
            return $callback();
        }

        return $this->remember($key, $ttl, $callback);
    }

    /**
     * Return aggregate dashboard statistics for TeamSA (cached with stampede lock).
     *
     * @return array<string, mixed>
     */
    public function getDashboardAdminStats(): array
    {
        $ttl = (int) config('cache.ttls.dashboard', 120);

        return $this->rememberWithLock(self::KEY_DASHBOARD_STATS, $ttl, function (): array {
            return [
                'total_students' => \App\Models\StudentRecord::where('grad', 0)->count(),
                'total_classes' => \App\Models\MyClass::count(),
                'total_sections' => \App\Models\Section::count(),
                'total_books' => \App\Models\Book::count(),
                'total_exams' => \App\Models\Exam::count(),
                'total_programs' => \App\Models\Program::where('is_active', true)->count(),
                'total_departments' => \App\Models\Department::where('is_active', true)->count(),
                'total_courses' => \App\Models\Subject::count(),
                'pending_backlogs_count' => \App\Models\StudentBacklog::whereIn('status', ['pending', 'registered'])->count(),
                'programs_summary' => \App\Models\Program::withCount(['semesters', 'studentRecords'])
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->take(6)
                    ->get(),
            ];
        });
    }

    /**
     * Invalidate cached TeamSA dashboard statistics.
     */
    public function forgetDashboardStats(): void
    {
        $this->forget(self::KEY_DASHBOARD_STATS);
    }

    /**
     * Return active departments list (cached).
     */
    public function getActiveDepartments(): Collection
    {
        $ttl = (int) config('cache.ttls.settings', 600);

        return $this->remember(self::KEY_DEPARTMENTS_ACTIVE, $ttl, function (): Collection {
            return \App\Models\Department::where('is_active', true)->orderBy('name')->get();
        });
    }

    /**
     * Invalidate cached active departments list.
     */
    public function forgetDepartments(): void
    {
        $this->forget(self::KEY_DEPARTMENTS_ACTIVE);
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
