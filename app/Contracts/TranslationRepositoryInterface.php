<?php

namespace App\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Translation Repository Contract
 * Following Repository Pattern for abstraction
 */
interface TranslationRepositoryInterface
{
    /**
     * Get all translations with optional filters
     */
    public function all(array $filters = []): Collection;

    /**
     * Get paginated translations with filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Find translation by ID
     */
    public function find(int $id): ?Translation;

    /**
     * Find translation by key and locale
     */
    public function findByKeyAndLocale(string $key, string $locale): ?Translation;

    /**
     * Create a new translation
     */
    public function create(array $data): Translation;

    /**
     * Update existing translation
     */
    public function update(int $id, array $data): bool;

    /**
     * Delete translation
     */
    public function delete(int $id): bool;

    /**
     * Search translations
     */
    public function search(string $query, array $filters = []): Collection;

    /**
     * Get translations for export (optimized for large datasets)
     */
    public function getForExport(string $locale, ?string $tag = null): Collection;

    /**
     * Bulk create translations
     */
    public function bulkCreate(array $translations): bool;

    /**
     * Get unique locales
     */
    public function getUniqueLocales(): array;

    /**
     * Get unique tags
     */
    public function getUniqueTags(): array;
}
