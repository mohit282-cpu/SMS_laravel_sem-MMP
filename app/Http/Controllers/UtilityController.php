<?php

namespace App\Http\Controllers;

/**
 * Handles utility endpoints previously defined as route closures so
 * `php artisan route:cache` succeeds in production deployments.
 */
class UtilityController extends Controller
{
    /**
     * Render dynamic XML sitemap for public campus portal pages.
     */
    public function sitemap()
    {
        $urls = [
            route('landing.home'),
            route('landing.about'),
            route('landing.events'),
            route('landing.contact'),
            route('admissions.results'),
            route('privacy_policy'),
            route('terms_of_use'),
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $loc) {
            $xml .= '  <url><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc></url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }

    /**
     * Render custom HTTP error pages cleanly.
     */
    public function errorPage(string $code)
    {
        $data = [];
        if ($code === '503' && request()->filled('reason')) {
            $data['reason'] = (string) request('reason');
        }

        return response()->view("errors.{$code}", $data, (int) $code);
    }

    /**
     * Path-traversal-safe fallback route to serve public storage uploads when
     * the `public/storage` symlink is unavailable on shared hosting.
     */
    public function publicStorageMedia(string $path)
    {
        $base = realpath(storage_path('app/public'));
        if (!$base) {
            abort(404);
        }

        $cleanPath = ltrim(str_replace(['\\', "\0"], ['/', ''], $path), '/');
        $fullPath = realpath($base . DIRECTORY_SEPARATOR . $cleanPath);
        if (!$fullPath || !str_starts_with($fullPath, $base . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath);
    }
}
