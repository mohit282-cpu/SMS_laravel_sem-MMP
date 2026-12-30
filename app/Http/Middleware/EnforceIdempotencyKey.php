<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces Idempotency-Key deduplication on critical mutation endpoints.
 * Backed by Cache/Redis so duplicate retries across horizontal instances
 * replay the original response instead of executing mutations twice.
 *
 * Usage:
 *   ->middleware('idempotency')          // enforces when header is supplied
 *   ->middleware('idempotency:required') // rejects missing header with 400
 */
class EnforceIdempotencyKey
{
    private const TTL_SECONDS = 86400; // 24 hours

    public function handle(Request $request, Closure $next, string $mode = 'optional')
    {
        if (!in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $key = trim((string) $request->header('Idempotency-Key', ''));

        if ($key === '') {
            if ($mode === 'required') {
                return response()->json([
                    'error' => 'Missing required Idempotency-Key header.',
                ], 400);
            }
            return $next($request);
        }

        if (strlen($key) > 128 || !preg_match('/^[a-zA-Z0-9_.:-]+$/', $key)) {
            return response()->json([
                'error' => 'Invalid Idempotency-Key header format.',
            ], 400);
        }

        $actor = optional($request->user())->id ?: $request->ip();
        $cacheKey = 'sms:idem:v1:' . hash('sha256', $actor . '|' . $request->method() . '|' . $request->path() . '|' . $key);
        $payloadHash = hash('sha256', (string) $request->getContent());

        // Atomic in-flight acquisition eliminates the get()-then-put() TOCTOU race
        // across concurrent requests and horizontal application instances.
        $processingRecord = [
            'state' => 'processing',
            'payload_hash' => $payloadHash,
        ];

        $acquired = false;
        try {
            $acquired = Cache::add($cacheKey, $processingRecord, 60);
        } catch (\Throwable $e) {
            // If Redis/cache is unreachable, allow the request to proceed to DB-level constraints
            return $next($request);
        }

        if (!$acquired) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                if (($cached['payload_hash'] ?? '') !== $payloadHash) {
                    return response()->json([
                        'error' => 'Idempotency-Key already used with a different request payload.',
                    ], 422);
                }

                if (($cached['state'] ?? '') === 'processing') {
                    return response()->json([
                        'error' => 'A request with this Idempotency-Key is currently processing.',
                    ], 409);
                }

                return response($cached['body'] ?? '', (int) ($cached['status'] ?? 200))
                    ->header('Content-Type', (string) ($cached['content_type'] ?? 'application/json'))
                    ->header('X-Idempotent-Replay', 'true');
            }

            // Cache entry expired between add() and get(); attempt one clean re-acquire
            if (!Cache::add($cacheKey, $processingRecord, 60)) {
                return response()->json([
                    'error' => 'A request with this Idempotency-Key is currently processing.',
                ], 409);
            }
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            throw $e;
        }

        if ($response instanceof Response) {
            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 500) {
                Cache::put($cacheKey, [
                    'state' => 'completed',
                    'payload_hash' => $payloadHash,
                    'status' => $status,
                    'content_type' => $response->headers->get('Content-Type', 'application/json'),
                    'body' => (string) $response->getContent(),
                ], self::TTL_SECONDS);
            } else {
                // Allow retries on 5xx server errors
                Cache::forget($cacheKey);
            }
        }

        return $response;
    }
}
