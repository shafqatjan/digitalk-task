<?php

namespace Tests\Feature;

use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Translation API Test
 * Comprehensive feature tests for translation endpoints
 */
class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_requires_authentication_for_translation_management(): void
    {
        $response = $this->postJson('/api/translations', [
            'key' => 'test.key',
            'locale' => 'en',
            'content' => 'Test content',
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function it_can_create_a_translation(): void
    {
        Sanctum::actingAs($this->user);

        $data = [
            'key' => 'welcome.message',
            'locale' => 'en',
            'content' => 'Welcome to our application',
            'tag' => 'web',
            'group' => 'general',
            'description' => 'Welcome message for users',
        ];

        $response = $this->postJson('/api/translations', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'key',
                    'locale',
                    'content',
                    'tag',
                    'group',
                    'description',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJson([
                'data' => [
                    'key' => 'welcome.message',
                    'locale' => 'en',
                    'content' => 'Welcome to our application',
                ],
            ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'welcome.message',
            'locale' => 'en',
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_translation(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/translations', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['key', 'locale', 'content']);
    }

    /** @test */
    public function it_prevents_duplicate_key_locale_combinations(): void
    {
        Sanctum::actingAs($this->user);

        Translation::factory()->create([
            'key' => 'duplicate.key',
            'locale' => 'en',
        ]);

        $response = $this->postJson('/api/translations', [
            'key' => 'duplicate.key',
            'locale' => 'en',
            'content' => 'Some content',
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function it_can_list_translations_with_pagination(): void
    {
        Sanctum::actingAs($this->user);

        Translation::factory()->count(30)->create();

        $response = $this->getJson('/api/translations?per_page=15');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'key', 'locale', 'content'],
                ],
                'links',
                'meta',
            ])
            ->assertJsonCount(15, 'data');
    }

    /** @test */
    public function it_can_filter_translations_by_locale(): void
    {
        Sanctum::actingAs($this->user);

        Translation::factory()->create(['locale' => 'en']);
        Translation::factory()->create(['locale' => 'fr']);
        Translation::factory()->create(['locale' => 'en']);

        $response = $this->getJson('/api/translations?locale=en');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function it_can_filter_translations_by_tag(): void
    {
        Sanctum::actingAs($this->user);

        Translation::factory()->create(['tag' => 'web']);
        Translation::factory()->create(['tag' => 'mobile']);
        Translation::factory()->create(['tag' => 'web']);

        $response = $this->getJson('/api/translations?tag=web');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    /** @test */
    public function it_can_show_a_single_translation(): void
    {
        Sanctum::actingAs($this->user);

        $translation = Translation::factory()->create();

        $response = $this->getJson("/api/translations/{$translation->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $translation->id,
                    'key' => $translation->key,
                    'locale' => $translation->locale,
                ],
            ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_translation(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/translations/99999');

        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_a_translation(): void
    {
        Sanctum::actingAs($this->user);

        $translation = Translation::factory()->create([
            'content' => 'Original content',
        ]);

        $response = $this->putJson("/api/translations/{$translation->id}", [
            'content' => 'Updated content',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'content' => 'Updated content',
                ],
            ]);

        $this->assertDatabaseHas('translations', [
            'id' => $translation->id,
            'content' => 'Updated content',
        ]);
    }

    /** @test */
    public function it_can_delete_a_translation(): void
    {
        Sanctum::actingAs($this->user);

        $translation = Translation::factory()->create();

        $response = $this->deleteJson("/api/translations/{$translation->id}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('translations', [
            'id' => $translation->id,
        ]);
    }

    /** @test */
    public function it_can_search_translations(): void
    {
        Sanctum::actingAs($this->user);

        Translation::factory()->create([
            'key' => 'search.test',
            'content' => 'This is searchable content',
        ]);

        Translation::factory()->create([
            'key' => 'other.key',
            'content' => 'Other content',
        ]);

        $response = $this->getJson('/api/translations/search?q=searchable');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /** @test */
    public function it_can_export_translations_without_auth(): void
    {
        Translation::factory()->create([
            'key' => 'welcome.message',
            'locale' => 'en',
            'content' => 'Welcome',
            'tag' => 'web',
        ]);

        Translation::factory()->create([
            'key' => 'goodbye.message',
            'locale' => 'en',
            'content' => 'Goodbye',
            'tag' => 'web',
        ]);

        $response = $this->getJson('/api/export/translations?locale=en');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'locale',
                'tag',
                'translations',
                'meta' => ['count', 'generated_at', 'response_time_ms'],
            ])
            ->assertJson([
                'locale' => 'en',
            ]);

        $this->assertArrayHasKey('welcome.message', $response->json('translations.web'));
    }

    /** @test */
    public function it_can_export_translations_filtered_by_tag(): void
    {
        Translation::factory()->create([
            'key' => 'web.key',
            'locale' => 'en',
            'tag' => 'web',
        ]);

        Translation::factory()->create([
            'key' => 'mobile.key',
            'locale' => 'en',
            'tag' => 'mobile',
        ]);

        $response = $this->getJson('/api/export/translations?locale=en&tag=web');

        $response->assertStatus(200)
            ->assertJson([
                'locale' => 'en',
                'tag' => 'web',
            ]);
    }

    /** @test */
    public function it_returns_cached_export_with_etag(): void
    {
        Translation::factory()->create(['locale' => 'en']);

        $response1 = $this->getJson('/api/export/translations?locale=en');
        $etag = $response1->headers->get('ETag');

        $this->assertNotNull($etag);

        // Second request with ETag should return 304
        $response2 = $this->getJson('/api/export/translations?locale=en', [
            'If-None-Match' => $etag,
        ]);

        $response2->assertStatus(304);
    }

    /** @test */
    public function it_can_get_available_locales(): void
    {
        Translation::factory()->create(['locale' => 'en']);
        Translation::factory()->create(['locale' => 'fr']);
        Translation::factory()->create(['locale' => 'es']);

        $response = $this->getJson('/api/export/locales');

        $response->assertStatus(200)
            ->assertJsonStructure(['data'])
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function it_can_get_translation_statistics(): void
    {
        Sanctum::actingAs($this->user);

        Translation::factory()->count(10)->create(['locale' => 'en']);
        Translation::factory()->count(5)->create(['locale' => 'fr']);

        $response = $this->getJson('/api/translations/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total_translations',
                    'total_locales',
                    'total_tags',
                    'by_locale',
                    'by_tag',
                ],
            ]);
    }

    /** @test */
    public function export_response_time_is_under_500ms_with_large_dataset(): void
    {
        // Create 1000 translations
        Translation::factory()->count(1000)->create(['locale' => 'en']);

        $startTime = microtime(true);
        $response = $this->getJson('/api/export/translations?locale=en');
        $endTime = microtime(true);

        $responseTime = ($endTime - $startTime) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(500, $responseTime, 'Export response time should be under 500ms');
    }
}
