<?php

namespace App\Http\Middleware;

use App\Services\LatencyMetricsService;
use App\Services\TracingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Adds W3C TraceContext / X-Request-Id correlation, captures p95/p99 latency
 * metrics, and logs structured telemetry for slow or failing requests without
 * recording sensitive PII or secrets.
 */
class RequestObservability
{
    protected TracingService $tracing;
    protected LatencyMetricsService $metrics;

    public function __construct(TracingService $tracing, LatencyMetricsService $metrics)
    {
        $this->tracing = $tracing;
        $this->metrics = $metrics;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $start = microtime(true);
        $this->tracing->startRequestContext(
            $request->header('traceparent'),
            $request->header('X-Request-Id')
        );

        $request->attributes->set('request_id', $this->tracing->getRequestId());
        $request->attributes->set('trace_id', $this->tracing->getTraceId());

        $response = $next($request);

        $durationMs = round((microtime(true) - $start) * 1000, 2);
        $status = method_exists($response, 'getStatusCode') ? (int) $response->getStatusCode() : 200;
        $route = $request->route();
        $routeGroup = ($route && $route->getName())
            ? explode('.', (string) $route->getName())[0]
            : (trim($request->segment(1) ?: 'root') ?: 'root');

        if (isset($response->headers)) {
            $response->headers->set('X-Request-Id', $this->tracing->getRequestId());
            $response->headers->set('traceparent', $this->tracing->buildTraceparent());
            $response->headers->set('Server-Timing', 'app;dur=' . $durationMs);
        }

        // Skip recording probe endpoints to avoid skewing application latency percentiles
        if (!in_array($routeGroup, ['health', 'ready'], true)) {
            $this->metrics->record($routeGroup, $durationMs, $status);
        }

        $slowMs = (float) config('app.slow_request_ms', 1000);
        if ($durationMs >= $slowMs || $status >= 500) {
            Log::warning('HTTP request telemetry alert', [
                'event' => $status >= 500 ? 'http.server_error' : 'http.slow_request',
                'request_id' => $this->tracing->getRequestId(),
                'trace_id' => $this->tracing->getTraceId(),
                'method' => $request->method(),
                'route' => ($route && $route->getName()) ? $route->getName() : $routeGroup,
                'status' => $status,
                'duration_ms' => $durationMs,
            ]);
        }

        return $response;
    }
}
