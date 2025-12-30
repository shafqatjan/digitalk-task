<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Optimized schema for high-performance translation management
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('key', 255)->comment('Translation key identifier');
            $table->string('locale', 10)->index()->comment('Language locale code (en, fr, es, etc.)');
            $table->text('content')->comment('Translated content');
            $table->string('tag', 50)->nullable()->index()->comment('Context tag (mobile, desktop, web)');
            $table->string('group', 100)->nullable()->index()->comment('Translation group for organization');
            $table->text('description')->nullable()->comment('Description of the translation');
            $table->timestamps();
            $table->softDeletes();
            
            // Composite unique index for key+locale combination
            $table->unique(['key', 'locale'], 'translations_key_locale_unique');
            
            // Composite index for common query patterns
            $table->index(['locale', 'tag'], 'translations_locale_tag_index');
            $table->index(['locale', 'group'], 'translations_locale_group_index');
            $table->index(['tag', 'group'], 'translations_tag_group_index');
            
            // Full-text index for content search (MySQL only - skip for SQLite)
            if (DB::getDriverName() !== 'sqlite') {
                $table->fullText(['content', 'key'], 'translations_content_search');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
