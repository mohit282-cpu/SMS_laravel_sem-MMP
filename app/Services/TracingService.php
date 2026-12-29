<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Lightweight W3C TraceContext / OpenTelemetry-compatible tracing service.
 * Propagates trace_id & span_id across HTTP requests, DB queries, cache
 * operations, and external service calls without requiring a heavy native
 * extension in every environment.
 */
class TracingService
{
    protected ?string $traceId = null;
    protected ?string $parentSpanId = null;
    protected ?string $requestId = null;
    /** @var array<int, array<string, mixed>> */
    protected array $spans = [];

    /**
     * Initialize trace context from incoming W3C traceparent & X-Request-Id headers.
     */
    public function startRequestContext(?string $incomingTraceparent, ?string $incomingRequestId): void
    {
        $this->requestId = ($incomingRequestId && preg_match('/^[a-zA-Z0-9_-]{8,128}$/', $incomingRequestId))
            ? $incomingRequestId
            : bin2hex(random_bytes(16));

        if ($incomingTraceparent && preg_match('/^00-([0-9a-f]{32})-([0-9a-f]{16})-[0-9a-f]{2}$/i', trim($incomingTraceparent), $m)) {
            $this->traceId = strtolower($m[1]);
            $this->parentSpanId = strtolower($m[2]);
        } else {
            $this->traceId = bin2hex(random_bytes(16));
            $this->parentSpanId = bin2hex(random_bytes(8));
        }

        $this->spans = [];
    }

    public function getTraceId(): string
    {
        if (!$this->traceId) {
            $this->traceId = bin2hex(random_bytes(16));
        }
        return $this->traceId;
    }

    public function getRequestId(): string
    {
        if (!$this->requestId) {
            $this->requestId = bin2hex(random_bytes(16));
        }
        return $this->requestId;
    }

    public function buildTraceparent(?string $spanId = null): string
    {
        $sid = $spanId ?: ($this->parentSpanId ?: bin2hex(random_bytes(8)));
        return sprintf('00-%s-%s-01', $this->getTraceId(), $sid);
    }

    /**
     * Trace a synchronous operation and record an OpenTelemetry-shaped span.
     *
     * @param  string                $name
     * @param  Closure               $callback
     * @param  array<string, mixed>  $attributes
     * @return mixed
     */
    public function span(string $name, Closure $callback, array $attributes = [])
    {
        $spanId = bin2hex(random_bytes(8));
        $startNs = (int) (microtime(true) * 1e9);
        $status = 'OK';

        try {
            return $callback();
        } catch (Throwable $e) {
            $status = 'ERROR';
            $attributes['error.type'] = get_class($e);
            throw $e;
        } finally {
            $endNs = (int) (microtime(true) * 1e9);
            if (count($this->spans) < 50) {
                $this->spans[] = [
                    'trace_id' => $this->getTraceId(),
                    'span_id' => $spanId,
                    'parent_span_id' => $this->parentSpanId,
                    'name' => $name,
                    'start_time_unix_nano' => $startNs,
                    'end_time_unix_nano' => $endNs,
                    'duration_ms' => round(($endNs - $startNs) / 1e6, 2),
                    'status' => $status,
                    'attributes' => $attributes,
                ];
            }
        }
    }

    /**
     * Return collected spans for the current request lifecycle.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSpans(): array
    {
        return $this->spans;
    }

    /**
     * Emit slow-query telemetry without logging sensitive bound values.
     */
    public function recordSlowQuery(string $connection, float $timeMs, string $sqlFingerprint): void
    {
        Log::warning('Slow database query detected', [
            'event' => 'db.slow_query',
            'request_id' => $this->getRequestId(),
            'trace_id' => $this->getTraceId(),
            'connection' => $connection,
            'duration_ms' => round($timeMs, 2),
            'sql_fingerprint' => substr(preg_replace('/\s+/', ' ', $sqlFingerprint) ?? '', 0, 200),
        ]);
    }
}
