<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Cache/Redis-backed Circuit Breaker to prevent cascading failures when
 * downstream external services (push gateways, SMTP, SMS, webhooks) degrade.
 *
 * States: closed -> open -> half_open -> closed
 */
class CircuitBreaker
{
    public const STATE_CLOSED = 'closed';
    public const STATE_OPEN = 'open';
    public const STATE_HALF_OPEN = 'half_open';

    protected int $defaultFailureThreshold;
    protected int $defaultRecoverySeconds;

    public function __construct(?int $failureThreshold = null, ?int $recoverySeconds = null)
    {
        $this->defaultFailureThreshold = max(1, $failureThreshold ?? (int) config('services.circuit_breaker.failure_threshold', 5));
        $this->defaultRecoverySeconds = max(1, $recoverySeconds ?? (int) config('services.circuit_breaker.recovery_seconds', 60));
    }

    /**
     * Execute an external operation guarded by a named circuit breaker.
     *
     * @param  string        $serviceName
     * @param  Closure       $operation
     * @param  Closure|null  $fallback
     * @param  int|null      $failureThreshold
     * @param  int|null      $recoverySeconds
     * @return mixed
     */
    public function call(
        string $serviceName,
        Closure $operation,
        ?Closure $fallback = null,
        ?int $failureThreshold = null,
        ?int $recoverySeconds = null
    ) {
        $threshold = max(1, $failureThreshold ?? $this->defaultFailureThreshold);
        $recovery = max(1, $recoverySeconds ?? $this->defaultRecoverySeconds);
        $state = $this->getState($serviceName);

        if ($state === self::STATE_OPEN) {
            Log::warning('CircuitBreaker fast-failing open circuit', [
                'service' => $serviceName,
                'state' => $state,
            ]);
            if ($fallback) {
                return $fallback();
            }
            throw new \RuntimeException("Circuit breaker open for service: {$serviceName}");
        }

        try {
            $result = $operation();
            $this->recordSuccess($serviceName);
            return $result;
        } catch (Throwable $e) {
            $this->recordFailure($serviceName, $threshold, $recovery);
            if ($fallback) {
                return $fallback($e);
            }
            throw $e;
        }
    }

    public function getState(string $serviceName): string
    {
        $key = $this->key($serviceName);

        try {
            $data = Cache::get($key);
        } catch (Throwable $e) {
            // If Redis/cache is unavailable, fail open to origin instead of crashing requests
            return self::STATE_CLOSED;
        }

        if (!is_array($data)) {
            return self::STATE_CLOSED;
        }

        $state = (string) ($data['state'] ?? self::STATE_CLOSED);
        $openedAt = (int) ($data['opened_at'] ?? 0);
        $recovery = max(1, (int) ($data['recovery'] ?? $this->defaultRecoverySeconds));

        if ($state === self::STATE_OPEN && (time() - $openedAt) >= $recovery) {
            $data['state'] = self::STATE_HALF_OPEN;
            try {
                Cache::put($key, $data, $recovery * 4);
            } catch (Throwable $e) {
                // ignore cache write failure
            }
            return self::STATE_HALF_OPEN;
        }

        return $state;
    }

    /**
     * Return circuit status metadata for observability/health dashboards.
     *
     * @return array{service: string, state: string, failures: int, opened_at: int, recovery_seconds: int}
     */
    public function getStatus(string $serviceName): array
    {
        $state = $this->getState($serviceName);
        $data = [];
        try {
            $raw = Cache::get($this->key($serviceName));
            if (is_array($raw)) {
                $data = $raw;
            }
        } catch (Throwable $e) {
            // ignore
        }

        return [
            'service' => $serviceName,
            'state' => $state,
            'failures' => (int) ($data['failures'] ?? 0),
            'opened_at' => (int) ($data['opened_at'] ?? 0),
            'recovery_seconds' => (int) ($data['recovery'] ?? $this->defaultRecoverySeconds),
        ];
    }

    /**
     * Return a monitoring snapshot for a list of named external services.
     *
     * @param  array<int, string>  $services
     * @return array<string, array{service: string, state: string, failures: int, opened_at: int, recovery_seconds: int}>
     */
    public function snapshot(array $services): array
    {
        $out = [];
        foreach ($services as $svc) {
            $out[$svc] = $this->getStatus($svc);
        }
        return $out;
    }

    public function recordSuccess(string $serviceName): void
    {
        try {
            Cache::forget($this->key($serviceName));
        } catch (Throwable $e) {
            // ignore cache outage
        }
    }

    public function recordFailure(string $serviceName, ?int $failureThreshold = null, ?int $recoverySeconds = null): void
    {
        $threshold = max(1, $failureThreshold ?? $this->defaultFailureThreshold);
        $recovery = max(1, $recoverySeconds ?? $this->defaultRecoverySeconds);
        $key = $this->key($serviceName);

        try {
            $data = Cache::get($key);
        } catch (Throwable $e) {
            return;
        }

        if (!is_array($data)) {
            $data = ['failures' => 0, 'state' => self::STATE_CLOSED, 'opened_at' => 0, 'recovery' => $recovery];
        }

        $data['failures'] = (int) ($data['failures'] ?? 0) + 1;
        $data['recovery'] = $recovery;

        if ($data['failures'] >= $threshold || ($data['state'] ?? '') === self::STATE_HALF_OPEN) {
            $data['state'] = self::STATE_OPEN;
            $data['opened_at'] = time();
        }

        try {
            Cache::put($key, $data, $recovery * 4);
        } catch (Throwable $e) {
            // ignore cache outage
        }
    }

    public function reset(string $serviceName): void
    {
        try {
            Cache::forget($this->key($serviceName));
        } catch (Throwable $e) {
            // ignore cache outage
        }
    }

    protected function key(string $serviceName): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $serviceName) ?: 'default';
        return 'sms:cb:v1:' . $safe;
    }
}
