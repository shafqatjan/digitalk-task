<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Translation Model
 *
 * @property int $id
 * @property string $key
 * @property string $locale
 * @property string $content
 * @property string|null $tag
 * @property string|null $group
 * @property string|null $description
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 */
class Translation extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'locale',
        'content',
        'tag',
        'group',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Scope a query to only include translations of a specific locale.
     */
    public function scopeByLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }

    /**
     * Scope a query to only include translations with a specific tag.
     */
    public function scopeByTag(Builder $query, string $tag): Builder
    {
        return $query->where('tag', $tag);
    }

    /**
     * Scope a query to only include translations in a specific group.
     */
    public function scopeByGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    /**
     * Scope a query to search translations by key or content.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search) {
            $q->where('key', 'like', "%{$search}%")
                ->orWhere('content', 'like', "%{$search}%");
        });
    }

    /**
     * Scope for full-text search using MySQL MATCH AGAINST.
     */
    public function scopeFullTextSearch(Builder $query, string $search): Builder
    {
        return $query->whereRaw(
            'MATCH(content, `key`) AGAINST(? IN NATURAL LANGUAGE MODE)',
            [$search]
        );
    }

    /**
     * Scope to filter by multiple tags.
     */
    public function scopeByTags(Builder $query, array $tags): Builder
    {
        return $query->whereIn('tag', $tags);
    }

    /**
     * Scope to filter by multiple locales.
     */
    public function scopeByLocales(Builder $query, array $locales): Builder
    {
        return $query->whereIn('locale', $locales);
    }
}
