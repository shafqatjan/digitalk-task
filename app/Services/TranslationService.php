<?php

namespace App\Services;

use App\Contracts\TranslationRepositoryInterface;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Translation Service
 * Business logic layer for translation management
 */
class TranslationService
{
    /**
     * @var TranslationRepositoryInterface
     */
    protected TranslationRepositoryInterface $repository;

    public function __construct(TranslationRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get all translations with filters
     */
    public function getAllTranslations(array $filters = []): Collection
    {
        return $this->repository->all($filters);
    }

    /**
     * Get paginated translations
     */
    public function getPaginatedTranslations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($filters, $perPage);
    }

    /**
     * Get translation by ID
     */
    public function getTranslationById(int $id): ?Translation
    {
        return $this->repository->find($id);
    }

    /**
     * Create new translation
     */
    public function createTranslation(array $data): Translation
    {
        $this->validateTranslationData($data);
        
        // Check for duplicates
        $existing = $this->repository->findByKeyAndLocale($data['key'], $data['locale']);
        
        if ($existing) {
            throw ValidationException::withMessages([
                'key' => ['Translation already exists for this key and locale combination.'],
            ]);
        }
        
        return $this->repository->create($data);
    }

    /**
     * Update translation
     */
    public function updateTranslation(int $id, array $data): bool
    {
        $this->validateTranslationData($data, $id);
        
        // Check for duplicate key-locale combination
        if (isset($data['key']) && isset($data['locale'])) {
            $existing = $this->repository->findByKeyAndLocale($data['key'], $data['locale']);
            
            if ($existing && $existing->id !== $id) {
                throw ValidationException::withMessages([
                    'key' => ['Translation already exists for this key and locale combination.'],
                ]);
            }
        }
        
        return $this->repository->update($id, $data);
    }

    /**
     * Delete translation
     */
    public function deleteTranslation(int $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * Search translations
     */
    public function searchTranslations(string $query, array $filters = []): Collection
    {
        return $this->repository->search($query, $filters);
    }

    /**
     * Export translations for frontend (optimized)
     */
    public function exportTranslations(string $locale, ?string $tag = null): array
    {
        $translations = $this->repository->getForExport($locale, $tag);
        
        // Transform to key-value format for frontend consumption
        $result = [];
        
        foreach ($translations as $translation) {
            // Group by tag if present
            if ($translation->tag) {
                $result[$translation->tag][$translation->key] = $translation->content;
            } else {
                $result[$translation->key] = $translation->content;
            }
        }
        
        return $result;
    }

    /**
     * Get available locales
     */
    public function getAvailableLocales(): array
    {
        return $this->repository->getUniqueLocales();
    }

    /**
     * Get available tags
     */
    public function getAvailableTags(): array
    {
        return $this->repository->getUniqueTags();
    }

    /**
     * Validate translation data
     */
    protected function validateTranslationData(array $data, ?int $id = null): void
    {
        $rules = [
            'key' => 'required|string|max:255',
            'locale' => 'required|string|max:10',
            'content' => 'required|string',
            'tag' => 'nullable|string|max:50',
            'group' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ];
        
        $validator = Validator::make($data, $rules);
        
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    /**
     * Import translations from array
     */
    public function importTranslations(array $translations): int
    {
        $imported = 0;
        
        foreach ($translations as $translationData) {
            try {
                $this->createTranslation($translationData);
                $imported++;
            } catch (\Exception $e) {
                // Skip duplicates and continue
                continue;
            }
        }
        
        return $imported;
    }

    /**
     * Get translation statistics
     */
    public function getStatistics(): array
    {
        return Cache::remember('translation:statistics', 3600, function () {
            $locales = $this->getAvailableLocales();
            $tags = $this->getAvailableTags();
            
            $stats = [
                'total_translations' => Translation::count(),
                'total_locales' => count($locales),
                'total_tags' => count($tags),
                'by_locale' => [],
                'by_tag' => [],
            ];
            
            // Count by locale
            foreach ($locales as $locale) {
                $stats['by_locale'][$locale] = Translation::byLocale($locale)->count();
            }
            
            // Count by tag
            foreach ($tags as $tag) {
                $stats['by_tag'][$tag] = Translation::byTag($tag)->count();
            }
            
            return $stats;
        });
    }
}
