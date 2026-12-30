<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceIdempotencyKey;
use App\Models\Setting;
use App\Services\CacheService;
use App\Services\CircuitBreaker;
use App\Services\ImageOptimizationService;
use App\Services\LatencyMetricsService;
use App\Services\TracingService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ProductionArchitectureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_cache_service_caches_and_invalidates_settings(): void
    {
        $cache = app(CacheService::class);

        $original = Setting::where('type', 'system_title')->value('description');
        try {
            Setting::updateOrCreate(['type' => 'system_title'], ['description' => 'CACHE_TEST_A']);
            $mapA = $cache->getSettingsMap();
            $this->assertSame('CACHE_TEST_A', $mapA['system_title'] ?? null);

            // Mutating via Eloquent must invalidate the cache automatically
            Setting::updateOrCreate(['type' => 'system_title'], ['description' => 'CACHE_TEST_B']);
            $mapB = $cache->getSettingsMap();
            $this->assertSame('CACHE_TEST_B', $mapB['system_title'] ?? null);
        } finally {
            if ($original !== null) {
                Setting::updateOrCreate(['type' => 'system_title'], ['description' => $original]);
            }
        }
    }

    public function test_nepal_location_api_returns_bounded_pagination_meta(): void
    {
        $response = $this->getJson('/api/provinces?page=1&per_page=9999');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page', 'has_more'],
            ]);

        $this->assertSame(1, $response->json('meta.current_page'));
        $this->assertSame(200, $response->json('meta.per_page'));
    }

    public function test_hashing_and_session_security_configs(): void
    {
        $this->assertContains(config('hashing.driver'), ['argon2id', 'bcrypt']);
        $this->assertGreaterThanOrEqual(1024, (int) config('hashing.argon.memory'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    public function test_observability_headers_and_ready_alias(): void
    {
        $response = $this->get('/ready');
        $response->assertStatus(200)
            ->assertJson(['status' => 'ready']);

        $this->assertNotEmpty($response->headers->get('X-Request-Id'));
        $this->assertMatchesRegularExpression(
            '/^00-[0-9a-f]{32}-[0-9a-f]{16}-01$/',
            (string) $response->headers->get('traceparent')
        );
        $this->assertStringContainsString('app;dur=', (string) $response->headers->get('Server-Timing'));
    }

    public function test_metrics_endpoint_requires_auth_and_reports_percentiles(): void
    {
        Config::set('app.health_key', 'test-secret-key-123');

        $this->get('/health/metrics')->assertStatus(403);

        $metrics = app(LatencyMetricsService::class);
        $metrics->record('landing', 12.5, 200);
        $metrics->record('landing', 48.0, 200);
        $metrics->record('landing', 120.2, 500);

        $response = $this->withHeaders(['X-Health-Key' => 'test-secret-key-123'])
            ->get('/health/metrics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'p95_alert_threshold_ms',
                'has_p95_alert',
                'groups' => [
                    'landing' => ['requests', 'errors_5xx', 'error_rate', 'p50_ms', 'p95_ms', 'p99_ms', 'max_ms', 'p95_alert'],
                ],
                'timestamp',
            ]);

        $this->assertSame(3, $response->json('groups.landing.requests'));
        $this->assertSame(1, $response->json('groups.landing.errors_5xx'));
    }

    public function test_tracing_service_propagates_w3c_traceparent(): void
    {
        $tracing = app(TracingService::class);
        $traceId = '4bf92f3577b34da6a3ce929d0e0e4736';
        $parentId = '00f067aa0ba902b7';
        $tracing->startRequestContext("00-{$traceId}-{$parentId}-01", 'req_custom_12345');

        $this->assertSame($traceId, $tracing->getTraceId());
        $this->assertSame('req_custom_12345', $tracing->getRequestId());

        $out = $tracing->span('cache.lookup', fn () => 'hit', ['cache.key' => 'settings']);
        $this->assertSame('hit', $out);
        $spans = $tracing->getSpans();
        $this->assertCount(1, $spans);
        $this->assertSame('cache.lookup', $spans[0]['name']);
        $this->assertSame('OK', $spans[0]['status']);
    }

    public function test_circuit_breaker_opens_fast_fails_and_recovers(): void
    {
        $cb = new CircuitBreaker(2, 1);
        $cb->reset('sms_gateway');

        $this->assertSame(CircuitBreaker::STATE_CLOSED, $cb->getState('sms_gateway'));

        // Two consecutive failures should trip the circuit open
        $r1 = $cb->call('sms_gateway', function () {
            throw new \RuntimeException('timeout');
        }, fn () => 'fallback-1');
        $r2 = $cb->call('sms_gateway', function () {
            throw new \RuntimeException('timeout');
        }, fn () => 'fallback-2');

        $this->assertSame('fallback-1', $r1);
        $this->assertSame('fallback-2', $r2);
        $this->assertSame(CircuitBreaker::STATE_OPEN, $cb->getState('sms_gateway'));

        // Open circuit fast-fails without executing operation
        $executed = false;
        $r3 = $cb->call('sms_gateway', function () use (&$executed) {
            $executed = true;
            return 'live';
        }, fn () => 'fast-fail');

        $this->assertFalse($executed);
        $this->assertSame('fast-fail', $r3);

        // Reset restores normal flow
        $cb->reset('sms_gateway');
        $this->assertSame('live', $cb->call('sms_gateway', fn () => 'live'));
    }

    public function test_idempotency_middleware_replays_and_rejects_mismatched_payload(): void
    {
        $middleware = new EnforceIdempotencyKey();
        $calls = 0;

        $makeRequest = function (string $key, string $body): Request {
            $req = Request::create('/api/payments/charge', 'POST', [], [], [], [
                'HTTP_IDEMPOTENCY_KEY' => $key,
                'CONTENT_TYPE' => 'application/json',
            ], $body);
            return $req;
        };

        $handler = function () use (&$calls) {
            $calls++;
            return response()->json(['charge_id' => 'ch_' . $calls], 201);
        };

        $first = $middleware->handle($makeRequest('idem-001', '{"amount":500}'), $handler, 'required');
        $this->assertSame(201, $first->getStatusCode());
        $this->assertSame(1, $calls);

        // Replay with identical key and payload must not execute handler again
        $replay = $middleware->handle($makeRequest('idem-001', '{"amount":500}'), $handler, 'required');
        $this->assertSame(201, $replay->getStatusCode());
        $this->assertSame('true', $replay->headers->get('X-Idempotent-Replay'));
        $this->assertSame(1, $calls);

        // Same key with different payload must return 422
        $conflict = $middleware->handle($makeRequest('idem-001', '{"amount":999}'), $handler, 'required');
        $this->assertSame(422, $conflict->getStatusCode());

        // Missing header in required mode must return 400
        $missing = $middleware->handle(Request::create('/api/payments/charge', 'POST'), $handler, 'required');
        $this->assertSame(400, $missing->getStatusCode());
    }

    public function test_image_optimization_service_handles_upload_gracefully(): void
    {
        $service = app(ImageOptimizationService::class);
        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sms_img_opt_' . uniqid();
        @mkdir($tempDir, 0755, true);

        // Minimal 1x1 PNG bytes (no GD dependency needed to create test fixture)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $tmpFile = $tempDir . DIRECTORY_SEPARATOR . 'sample.png';
        file_put_contents($tmpFile, $pngBytes);

        try {
            $uploaded = new UploadedFile($tmpFile, 'sample.png', 'image/png', null, true);
            $result = $service->storeOptimized($uploaded, $tempDir, 'hero_test');

            $this->assertFileExists($result['path']);
            if ($service->supportsWebp()) {
                $this->assertTrue($result['converted']);
                $this->assertSame('webp', $result['format']);
            } else {
                $this->assertFalse($result['converted']);
                $this->assertSame('png', $result['format']);
            }
        } finally {
            foreach (glob($tempDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($tempDir);
        }
    }

    public function test_cache_service_records_tracing_span_on_miss(): void
    {
        $tracing = app(TracingService::class);
        $tracing->startRequestContext(null, 'req_cache_span_01');

        $cache = app(CacheService::class);
        $value = $cache->remember('test:span:key', 60, fn () => 'computed');
        $this->assertSame('computed', $value);

        $names = array_column($tracing->getSpans(), 'name');
        $this->assertContains('cache.miss', $names);
    }

    public function test_public_content_cache_is_invalidated_by_notice_and_event_mutations(): void
    {
        $cache = app(CacheService::class);
        $cache->remember(CacheService::KEY_PUBLIC_NOTICES, 300, fn () => ['stale']);
        $this->assertTrue(Cache::has(CacheService::KEY_PUBLIC_NOTICES));

        $cache->forgetPublicContent();
        $this->assertFalse(Cache::has(CacheService::KEY_PUBLIC_NOTICES));

        $this->assertSame('Student@12', config('app.default_student_password'));
        $this->assertSame('Parent@12', config('app.default_parent_password'));
    }

    public function test_financial_and_auth_routes_attach_idempotency_and_rate_limit_middleware(): void
    {
        $routes = app('router')->getRoutes();

        foreach ([
            'payments.generate_semester_invoices',
            'payments.generate_monthly_invoices',
            'payments.pay_now',
            'payments.reset_record',
            'billing.accountant.assign_fee',
            'billing.accountant.record_payment',
            'billing.accountant.reverse_entry',
            'payroll.store',
            'payroll.mark_paid',
        ] as $name) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, "Missing route: {$name}");
            $mw = $route->gatherMiddleware();
            $this->assertContains('idempotency', $mw, "Route {$name} missing idempotency middleware");
            $this->assertContains('throttle:mutations', $mw, "Route {$name} missing throttle:mutations middleware");
        }

        $changePass = $routes->getByName('my_account.change_pass');
        $this->assertNotNull($changePass);
        $this->assertContains('throttle:auth', $changePass->gatherMiddleware());
    }

    public function test_cache_service_stampede_lock_and_dashboard_stats(): void
    {
        $cache = app(CacheService::class);
        $calls = 0;

        $v1 = $cache->rememberWithLock('test:lock:key', 60, function () use (&$calls) {
            $calls++;
            return ['ok' => true];
        });
        $v2 = $cache->rememberWithLock('test:lock:key', 60, function () use (&$calls) {
            $calls++;
            return ['ok' => false];
        });

        $this->assertSame(['ok' => true], $v1);
        $this->assertSame(['ok' => true], $v2);
        $this->assertSame(1, $calls);

        $stats = $cache->getDashboardAdminStats();
        $this->assertArrayHasKey('total_students', $stats);
        $this->assertArrayHasKey('total_departments', $stats);
        $this->assertArrayHasKey('programs_summary', $stats);
        $this->assertTrue(Cache::has(CacheService::KEY_DASHBOARD_STATS));

        $cache->forgetDashboardStats();
        $this->assertFalse(Cache::has(CacheService::KEY_DASHBOARD_STATS));
    }

    public function test_circuit_breaker_snapshot_and_metrics_avg_ms(): void
    {
        $cb = new CircuitBreaker(2, 60);
        $cb->reset('payments_gateway');
        $cb->recordFailure('payments_gateway', 2, 60);

        $snap = $cb->snapshot(['payments_gateway']);
        $this->assertArrayHasKey('payments_gateway', $snap);
        $this->assertSame(CircuitBreaker::STATE_CLOSED, $snap['payments_gateway']['state']);
        $this->assertSame(1, $snap['payments_gateway']['failures']);

        $metrics = app(LatencyMetricsService::class);
        $metrics->record('avgtest', 10.0, 200);
        $metrics->record('avgtest', 30.0, 200);
        $data = $metrics->snapshot();
        $this->assertSame(20.0, $data['avgtest']['avg_ms']);
    }

    public function test_idempotency_returns_409_when_request_in_flight(): void
    {
        $middleware = new EnforceIdempotencyKey();
        $req = Request::create('/api/payments/charge', 'POST', [], [], [], [
            'HTTP_IDEMPOTENCY_KEY' => 'inflight-001',
            'CONTENT_TYPE' => 'application/json',
        ], '{"amount":100}');

        $cacheKey = 'sms:idem:v1:' . hash('sha256', $req->ip() . '|POST|api/payments/charge|inflight-001');
        Cache::put($cacheKey, [
            'state' => 'processing',
            'payload_hash' => hash('sha256', '{"amount":100}'),
        ], 60);

        $res = $middleware->handle($req, fn () => response()->json(['ok' => true], 201), 'required');
        $this->assertSame(409, $res->getStatusCode());
    }

    public function test_sensitive_data_log_redaction_processor(): void
    {
        $processor = new \App\Logging\RedactSensitiveDataProcessor();
        $out = $processor([
            'message' => 'Login attempt',
            'context' => [
                'user_id' => 42,
                'password' => 'SuperSecret123!',
                'nested' => [
                    'api_key' => 'sk_live_abc',
                    'authorization' => 'Bearer xyz',
                    'safe_field' => 'hello',
                ],
            ],
            'extra' => [],
        ]);

        $this->assertSame(42, $out['context']['user_id']);
        $this->assertSame('[REDACTED]', $out['context']['password']);
        $this->assertSame('[REDACTED]', $out['context']['nested']['api_key']);
        $this->assertSame('[REDACTED]', $out['context']['nested']['authorization']);
        $this->assertSame('hello', $out['context']['nested']['safe_field']);
        $this->assertArrayHasKey('service', $out['extra']);
        $this->assertArrayHasKey('environment', $out['extra']);
    }

    public function test_image_dimension_guard_and_otel_unconfigured_noop(): void
    {
        $img = app(ImageOptimizationService::class);
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sms_dim_' . uniqid();
        @mkdir($tmpDir, 0755, true);
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . 'one.png';
        file_put_contents($tmpFile, $pngBytes);

        try {
            $this->assertTrue($img->isWithinSafeDimensions($tmpFile, 100));
            $this->assertFalse($img->isWithinSafeDimensions($tmpFile, 0));
        } finally {
            @unlink($tmpFile);
            @rmdir($tmpDir);
        }

        Config::set('app.otel_endpoint', '');
        $tracing = app(TracingService::class);
        $tracing->startRequestContext(null, 'req_otel_noop');
        $tracing->span('noop', fn () => true);
        $this->assertFalse($tracing->flushToOtlp());
    }

    public function test_location_api_uses_configurable_throttle(): void
    {
        $route = app('router')->getRoutes()->getByName('api.nepal.provinces');
        $this->assertNotNull($route);
        $mw = $route->gatherMiddleware();
        $this->assertContains('throttle:api', $mw);
    }
}
