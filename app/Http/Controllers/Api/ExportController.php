<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Export Controller
 * Handles translation export for frontend applications with CDN support
 *
 * @group Export
 */
class ExportController extends Controller
{
    /**
     * @var TranslationService
     */
    protected TranslationService $translationService;

    public function __construct(TranslationService $translationService)
    {
        $this->translationService = $translationService;
    }

    /**
     * Export translations for frontend consumption
     *
     * This endpoint is optimized for large datasets and returns cached responses
     * with proper ETags for CDN integration. Always returns updated translations.
     *
     * @queryParam locale string required The locale to export. Example: en
     * @queryParam tag string Optional tag filter. Example: web
     *
     * @response 200 {
     *   "locale": "en",
     *   "tag": null,
     *   "translations": {
     *     "welcome.message": "Welcome to our application",
     *     "login.button": "Login",
     *     "logout.button": "Logout"
     *   },
     *   "meta": {
     *     "count": 3,
     *     "generated_at": "2025-12-29T10:00:00Z"
     *   }
     * }
     */
    public function export(Request $request): JsonResponse
    {
        $startTime = microtime(true);

        $request->validate([
            'locale' => 'required|string|max:10',
            'tag' => 'nullable|string|max:50',
        ]);

        $locale = $request->input('locale');
        $tag = $request->input('tag');

        // Generate cache key
        $cacheKey = "export:{$locale}" . ($tag ? ":{$tag}" : '');
        $etagKey = "etag:{$cacheKey}";

        // Generate ETag based on latest update timestamp
        $etag = Cache::remember($etagKey, 3600, function () use ($locale, $tag) {
            return md5($locale . $tag . now()->timestamp);
        });

        // Check if client has cached version
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304);
        }

        // Get translations with caching
        $translations = Cache::remember($cacheKey, 3600, function () use ($locale, $tag) {
            return $this->translationService->exportTranslations($locale, $tag);
        });

        $responseTime = round((microtime(true) - $startTime) * 1000, 2);

        $response = [
            'locale' => $locale,
            'tag' => $tag,
            'translations' => $translations,
            'meta' => [
                'count' => $this->countTranslations($translations),
                'generated_at' => now()->toIso8601String(),
                'response_time_ms' => $responseTime,
            ],
        ];

        return response()
            ->json($response)
            ->header('ETag', $etag)
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('X-Response-Time', $responseTime . 'ms');
    }

    /**
     * Export all available locales
     *
     * @response 200 {
     *   "data": ["en", "fr", "es", "de"]
     * }
     */
    public function locales(): JsonResponse
    {
        $locales = $this->translationService->getAvailableLocales();

        return response()
            ->json(['data' => $locales])
            ->header('Cache-Control', 'public, max-age=7200');
    }

    /**
     * Export all available tags
     *
     * @response 200 {
     *   "data": ["web", "mobile", "desktop", "api"]
     * }
     */
    public function tags(): JsonResponse
    {
        $tags = $this->translationService->getAvailableTags();

        return response()
            ->json(['data' => $tags])
            ->header('Cache-Control', 'public, max-age=7200');
    }

    /**
     * Count translations recursively
     */
    protected function countTranslations(array $translations): int
    {
        $count = 0;
        
        foreach ($translations as $value) {
            if (is_array($value)) {
                $count += $this->countTranslations($value);
            } else {
                $count++;
            }
        }
        
        return $count;
    }

    /**
     * Clear export cache for a specific locale and tag
     *
     * @bodyParam locale string required The locale. Example: en
     * @bodyParam tag string Optional tag. Example: web
     *
     * @response 200 {
     *   "message": "Cache cleared successfully"
     * }
     */
    public function clearCache(Request $request): JsonResponse
    {
        $request->validate([
            'locale' => 'required|string|max:10',
            'tag' => 'nullable|string|max:50',
        ]);

        $locale = $request->input('locale');
        $tag = $request->input('tag');

        $cacheKey = "export:{$locale}" . ($tag ? ":{$tag}" : '');
        $etagKey = "etag:{$cacheKey}";

        Cache::forget($cacheKey);
        Cache::forget($etagKey);

        return response()->json([
            'message' => 'Cache cleared successfully',
            'locale' => $locale,
            'tag' => $tag,
        ]);
    }
}
