<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // App UI is Bootstrap 4; Laravel 8 defaults to Tailwind pagination
        // markup, which renders broken/duplicated controls on every list page.
        \Illuminate\Pagination\Paginator::useBootstrap();

        if ($this->app->environment('production') || config('app.force_https', false)) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\View::composer(
            ['partials.top_menu', 'partials.mobile_dock', 'partials.menu', 'partials.header', 'pages.student.menu'],
            \App\Http\View\Composers\ShellComposer::class
        );

        // Emit structured slow-query telemetry without logging bound values
        $slowQueryMs = (float) config('app.slow_query_ms', 250);
        if ($slowQueryMs > 0) {
            \Illuminate\Support\Facades\DB::listen(function ($query) use ($slowQueryMs) {
                if ($query->time >= $slowQueryMs) {
                    app(\App\Services\TracingService::class)->recordSlowQuery(
                        (string) $query->connectionName,
                        (float) $query->time,
                        (string) $query->sql
                    );
                }
            });
        }
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if ($this->app->isLocal() && class_exists(\Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider::class)) {
            $this->app->register(\Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider::class);
        }
        $this->app->singleton(\App\Services\NepaliDateService::class, function () {
            return new \App\Services\NepaliDateService();
        });
        $this->app->alias(\App\Services\NepaliDateService::class, \App\Services\BikramSambatService::class);
        $this->app->alias(\App\Services\NepaliDateService::class, 'nepali_date');

        $this->app->singleton(\App\Services\AuditLogService::class, function () {
            return new \App\Services\AuditLogService();
        });
        $this->app->alias(\App\Services\AuditLogService::class, 'audit_log');

        $this->app->singleton(\App\Services\CacheService::class, function () {
            return new \App\Services\CacheService();
        });

        $this->app->singleton(\App\Services\TracingService::class, function () {
            return new \App\Services\TracingService();
        });

        $this->app->singleton(\App\Services\LatencyMetricsService::class, function () {
            return new \App\Services\LatencyMetricsService();
        });

        $this->app->singleton(\App\Services\CircuitBreaker::class, function () {
            return new \App\Services\CircuitBreaker();
        });
    }
}
