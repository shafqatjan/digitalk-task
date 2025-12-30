<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Translation\StoreTranslationRequest;
use App\Http\Requests\Translation\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Translation API Controller
 * Handles all translation CRUD operations
 *
 * @group Translation Management
 */
class TranslationController extends Controller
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
     * Display a listing of translations
     *
     * @queryParam locale string Filter by locale. Example: en
     * @queryParam tag string Filter by tag. Example: mobile
     * @queryParam group string Filter by group. Example: auth
     * @queryParam page integer Page number for pagination. Example: 1
     * @queryParam per_page integer Items per page. Example: 15
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "key": "welcome.message",
     *       "locale": "en",
     *       "content": "Welcome to our application",
     *       "tag": "web",
     *       "group": "general",
     *       "description": "Welcome message",
     *       "created_at": "2025-12-29T10:00:00Z",
     *       "updated_at": "2025-12-29T10:00:00Z"
     *     }
     *   ],
     *   "links": {},
     *   "meta": {}
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['locale', 'tag', 'group', 'locales', 'tags']);
        $perPage = $request->input('per_page', 15);

        $translations = $this->translationService->getPaginatedTranslations($filters, $perPage);

        return TranslationResource::collection($translations);
    }

    /**
     * Store a newly created translation
     *
     * @bodyParam key string required The translation key. Example: welcome.message
     * @bodyParam locale string required The locale code. Example: en
     * @bodyParam content string required The translation content. Example: Welcome
     * @bodyParam tag string The context tag. Example: web
     * @bodyParam group string The translation group. Example: general
     * @bodyParam description string Description of the translation.
     *
     * @response 201 {
     *   "data": {
     *     "id": 1,
     *     "key": "welcome.message",
     *     "locale": "en",
     *     "content": "Welcome to our application",
     *     "tag": "web",
     *     "group": "general",
     *     "description": "Welcome message",
     *     "created_at": "2025-12-29T10:00:00Z",
     *     "updated_at": "2025-12-29T10:00:00Z"
     *   }
     * }
     */
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = $this->translationService->createTranslation($request->validated());

        return (new TranslationResource($translation))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified translation
     *
     * @urlParam id integer required The translation ID. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "key": "welcome.message",
     *     "locale": "en",
     *     "content": "Welcome to our application",
     *     "tag": "web",
     *     "group": "general",
     *     "description": "Welcome message",
     *     "created_at": "2025-12-29T10:00:00Z",
     *     "updated_at": "2025-12-29T10:00:00Z"
     *   }
     * }
     */
    public function show(int $id): TranslationResource
    {
        $translation = $this->translationService->getTranslationById($id);

        if (!$translation) {
            abort(404, 'Translation not found');
        }

        return new TranslationResource($translation);
    }

    /**
     * Update the specified translation
     *
     * @urlParam id integer required The translation ID. Example: 1
     * @bodyParam key string The translation key. Example: welcome.message
     * @bodyParam locale string The locale code. Example: en
     * @bodyParam content string The translation content. Example: Welcome
     * @bodyParam tag string The context tag. Example: web
     * @bodyParam group string The translation group. Example: general
     * @bodyParam description string Description of the translation.
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "key": "welcome.message",
     *     "locale": "en",
     *     "content": "Welcome to our application",
     *     "tag": "web",
     *     "group": "general",
     *     "description": "Welcome message",
     *     "created_at": "2025-12-29T10:00:00Z",
     *     "updated_at": "2025-12-29T10:00:00Z"
     *   }
     * }
     */
    public function update(UpdateTranslationRequest $request, int $id): TranslationResource
    {
        $this->translationService->updateTranslation($id, $request->validated());
        $translation = $this->translationService->getTranslationById($id);

        return new TranslationResource($translation);
    }

    /**
     * Remove the specified translation
     *
     * @urlParam id integer required The translation ID. Example: 1
     *
     * @response 204 {}
     */
    public function destroy(int $id): JsonResponse
    {
        $this->translationService->deleteTranslation($id);

        return response()->json(null, 204);
    }

    /**
     * Search translations
     *
     * @queryParam q string required Search query. Example: welcome
     * @queryParam locale string Filter by locale. Example: en
     * @queryParam tag string Filter by tag. Example: web
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "key": "welcome.message",
     *       "locale": "en",
     *       "content": "Welcome to our application",
     *       "tag": "web",
     *       "group": "general",
     *       "description": "Welcome message",
     *       "created_at": "2025-12-29T10:00:00Z",
     *       "updated_at": "2025-12-29T10:00:00Z"
     *     }
     *   ]
     * }
     */
    public function search(Request $request): AnonymousResourceCollection
    {
        $query = $request->input('q', '');
        $filters = $request->only(['locale', 'tag', 'group']);

        $translations = $this->translationService->searchTranslations($query, $filters);

        return TranslationResource::collection($translations);
    }

    /**
     * Get translation statistics
     *
     * @response 200 {
     *   "data": {
     *     "total_translations": 100000,
     *     "total_locales": 5,
     *     "total_tags": 4,
     *     "by_locale": {
     *       "en": 25000,
     *       "fr": 25000,
     *       "es": 25000
     *     },
     *     "by_tag": {
     *       "web": 30000,
     *       "mobile": 30000
     *     }
     *   }
     * }
     */
    public function statistics(): JsonResponse
    {
        $stats = $this->translationService->getStatistics();

        return response()->json(['data' => $stats]);
    }
}
