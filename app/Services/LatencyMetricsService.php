<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tracks rolling response-time samples in Cache/Redis to expose p50/p95/p99
 * latency percentiles and error rates without external APM dependencies.
 */
class LatencyMetricsService
{
    private const KEY_GROUPS = 'sms:metrics:v1:groups';
    private const MAX_SAMPLES = 200;
    private const TTL_SECONDS = 3600;

    /**
     * Record a single request duration sample for a logical route group.
     */
    public function record(string $group, float $durationMs, int $statusCode): void
    {
        $safeGroup = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $group) ?: 'default';
        $sampleKey = 'sms:metrics:v1:samples:' . $safeGroup;
        $counterKey = 'sms:metrics:v1:counters:' . $safeGroup;

        try {
            $groups = Cache::get(self::KEY_GROUPS, []);
            if (!is_array($groups)) {
                $groups = [];
            }
            if (!in_array($safeGroup, $groups, true)) {
                $groups[] = $safeGroup;
                // Bound tracked groups to prevent unbounded key growth
                if (count($groups) > 50) {
                    $groups = array_slice($groups, -50);
                }
                Cache::put(self::KEY_GROUPS, $groups, self::TTL_SECONDS);
            }

            $samples = Cache::get($sampleKey, []);
            if (!is_array($samples)) {
                $samples = [];
            }
            $samples[] = round(max(0.0, $durationMs), 2);
            if (count($samples) > self::MAX_SAMPLES) {
                $samples = array_slice($samples, -self::MAX_SAMPLES);
            }
            Cache::put($sampleKey, $samples, self::TTL_SECONDS);

            $counters = Cache::get($counterKey, ['count' => 0, 'errors' => 0]);
            if (!is_array($counters)) {
                $counters = ['count' => 0, 'errors' => 0];
            }
            $counters['count'] = (int) ($counters['count'] ?? 0) + 1;
            if ($statusCode >= 500) {
                $counters['errors'] = (int) ($counters['errors'] ?? 0) + 1;
            }
            Cache::put($counterKey, $counters, self::TTL_SECONDS);
        } catch (Throwable $e) {
            // Telemetry must never break request handling.
        }
    }

    /**
     * Return computed latency percentile snapshots for all tracked route groups.
     *
     * @return array<string, array<string, mixed>>
     */
    public function snapshot(): array
    {
        $threshold = (float) config('app.p95_alert_ms', 800);
        $result = [];

        try {
            $groups = Cache::get(self::KEY_GROUPS, []);
            if (!is_array($groups)) {
                return [];
            }

            foreach ($groups as $group) {
                $samples = Cache::get('sms:metrics:v1:samples:' . $group, []);
                $counters = Cache::get('sms:metrics:v1:counters:' . $group, ['count' => 0, 'errors' => 0]);

                if (!is_array($samples) || empty($samples)) {
                    continue;
                }

                sort($samples, SORT_NUMERIC);
                $total = (int) ($counters['count'] ?? count($samples));
                $errors = (int) ($counters['errors'] ?? 0);
                $p95 = $this->percentile($samples, 95);

                $avg = round(array_sum($samples) / count($samples), 2);

                $result[$group] = [
                    'requests' => $total,
                    'errors_5xx' => $errors,
                    'error_rate' => $total > 0 ? round($errors / $total, 4) : 0.0,
                    'sample_size' => count($samples),
                    'avg_ms' => $avg,
                    'p50_ms' => $this->percentile($samples, 50),
                    'p95_ms' => $p95,
                    'p99_ms' => $this->percentile($samples, 99),
                    'max_ms' => round((float) end($samples), 2),
                    'p95_alert' => $p95 > $threshold,
                ];
            }
        } catch (Throwable $e) {
            return [];
        }

        return $result;
    }

    /**
     * Nearest-rank percentile helper on a sorted numeric array.
     *
     * @param  array<int, float|int>  $sorted
     */
    protected function percentile(array $sorted, float $percentile): float
    {
        $n = count($sorted);
        if ($n === 0) {
            return 0.0;
        }
        $rank = (int) ceil(($percentile / 100) * $n);
        $index = max(0, min($n - 1, $rank - 1));
        return round((float) $sorted[$index], 2);
    }
}
