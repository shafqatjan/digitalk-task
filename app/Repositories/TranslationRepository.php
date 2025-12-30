<?php

namespace App\Repositories;

use App\Contracts\TranslationRepositoryInterface;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Translation Repository Implementation
 * Handles all database operations for translations with optimization
 */
class TranslationRepository implements TranslationRepositoryInterface
{
    /**
     * @var Translation
     */
    protected Translation $model;

    /**
     * Cache duration in seconds (1 hour)
     */
    protected int $cacheDuration = 3600;

    public function __construct(Translation $model)
    {
        $this->model = $model;
    }

    /**
     * Get all translations with optional filters
     */
    public function all(array $filters = []): Collection
    {
        return $this->applyFilters($this->model->newQuery(), $filters)->get();
    }

    /**
     * Get paginated translations with filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->applyFilters($this->model->newQuery(), $filters);
        
        return $query->latest()->paginate($perPage);
    }

    /**
     * Find translation by ID
     */
    public function find(int $id): ?Translation
    {
        return Cache::remember(
            "translation:{$id}",
            $this->cacheDuration,
            fn() => $this->model->find($id)
        );
    }

    /**
     * Find translation by key and locale
     */
    public function findByKeyAndLocale(string $key, string $locale): ?Translation
    {
        return Cache::remember(
            "translation:{$key}:{$locale}",
            $this->cacheDuration,
            fn() => $this->model
                ->where('key', $key)
                ->where('locale', $locale)
                ->first()
        );
    }

    /**
     * Create a new translation
     */
    public function create(array $data): Translation
    {
        $translation = $this->model->create($data);
        
        // Clear related caches
        $this->clearCache($translation);
        
        return $translation;
    }

    /**
     * Update existing translation
     */
    public function update(int $id, array $data): bool
    {
        $translation = $this->model->findOrFail($id);
        $result = $translation->update($data);
        
        // Clear related caches
        $this->clearCache($translation);
        
        return $result;
    }

    /**
     * Delete translation
     */
    public function delete(int $id): bool
    {
        $translation = $this->model->findOrFail($id);
        $this->clearCache($translation);
        
        return $translation->delete();
    }

    /**
     * Search translations
     */
    public function search(string $query, array $filters = []): Collection
    {
        $searchQuery = $this->model->newQuery();
        
        // Apply full-text search if available
        if (!empty($query)) {
            try {
                $searchQuery->fullTextSearch($query);
            } catch (\Exception $e) {
                // Fallback to LIKE search if full-text fails
                $searchQuery->search($query);
            }
        }
        
        return $this->applyFilters($searchQuery, $filters)->get();
    }

    /**
     * Get translations for export (optimized for large datasets)
     */
    public function getForExport(string $locale, ?string $tag = null): Collection
    {
        $cacheKey = "translations:export:{$locale}" . ($tag ? ":{$tag}" : '');
        
        return Cache::remember($cacheKey, $this->cacheDuration, function () use ($locale, $tag) {
            $query = $this->model->newQuery()
                ->select(['key', 'locale', 'content', 'tag', 'group'])
                ->where('locale', $locale);
            
            if ($tag) {
                $query->where('tag', $tag);
            }
            
            // Use chunk for memory efficiency with large datasets
            return $query->get();
        });
    }

    /**
     * Bulk create translations
     */
    public function bulkCreate(array $translations): bool
    {
        DB::beginTransaction();
        
        try {
            // Use insert for better performance
            $this->model->insert($translations);
            
            DB::commit();
            
            // Clear all export caches
            Cache::tags(['translations_export'])->flush();
            
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get unique locales
     */
    public function getUniqueLocales(): array
    {
        return Cache::remember('translations:locales', $this->cacheDuration, function () {
            return $this->model
                ->distinct()
                ->pluck('locale')
                ->toArray();
        });
    }

    /**
     * Get unique tags
     */
    public function getUniqueTags(): array
    {
        return Cache::remember('translations:tags', $this->cacheDuration, function () {
            return $this->model
                ->distinct()
                ->whereNotNull('tag')
                ->pluck('tag')
                ->toArray();
        });
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters($query, array $filters)
    {
        if (!empty($filters['locale'])) {
            $query->byLocale($filters['locale']);
        }
        
        if (!empty($filters['tag'])) {
            $query->byTag($filters['tag']);
        }
        
        if (!empty($filters['group'])) {
            $query->byGroup($filters['group']);
        }
        
        if (!empty($filters['locales'])) {
            $query->byLocales($filters['locales']);
        }
        
        if (!empty($filters['tags'])) {
            $query->byTags($filters['tags']);
        }
        
        return $query;
    }

    /**
     * Clear translation caches
     */
    protected function clearCache(Translation $translation): void
    {
        Cache::forget("translation:{$translation->id}");
        Cache::forget("translation:{$translation->key}:{$translation->locale}");
        Cache::forget("translations:export:{$translation->locale}");
        Cache::forget("translations:export:{$translation->locale}:{$translation->tag}");
        Cache::forget('translations:locales');
        Cache::forget('translations:tags');
    }
}
