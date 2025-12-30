<?php

namespace App\Console\Commands;

use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Seed Translations Command
 * Generates bulk translations for performance testing
 */
class SeedTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:seed {count=100000 : Number of translations to generate}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the database with bulk translations for performance testing';

    /**
     * Available locales
     */
    protected array $locales = ['en', 'fr', 'es', 'de', 'it', 'pt', 'zh', 'ja'];

    /**
     * Available tags
     */
    protected array $tags = ['web', 'mobile', 'desktop', 'api', 'email'];

    /**
     * Available groups
     */
    protected array $groups = [
        'auth', 'navigation', 'messages', 'errors', 'validation',
        'general', 'dashboard', 'settings', 'profile', 'notifications'
    ];

    /**
     * Sample translation keys
     */
    protected array $keyPrefixes = [
        'user', 'product', 'order', 'message', 'error', 'button',
        'label', 'title', 'form', 'table', 'menu', 'page'
    ];

    /**
     * Sample translation actions
     */
    protected array $keySuffixes = [
        'create', 'update', 'delete', 'view', 'list', 'show',
        'edit', 'save', 'cancel', 'confirm', 'submit', 'reset'
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->argument('count');
        $batchSize = 1000;
        $batches = (int) ceil($count / $batchSize);

        $this->info("Starting to seed {$count} translations in {$batches} batches...");

        $bar = $this->output->createProgressBar($batches);
        $bar->start();

        $startTime = microtime(true);
        $seeded = 0;

        DB::beginTransaction();

        try {
            for ($i = 0; $i < $batches; $i++) {
                $currentBatchSize = min($batchSize, $count - $seeded);
                $translations = [];

                for ($j = 0; $j < $currentBatchSize; $j++) {
                    $translations[] = [
                        'key' => $this->generateKey($seeded + $j),
                        'locale' => $this->locales[array_rand($this->locales)],
                        'content' => $this->generateContent(),
                        'tag' => $this->tags[array_rand($this->tags)],
                        'group' => $this->groups[array_rand($this->groups)],
                        'description' => rand(0, 1) ? 'Translation description' : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                DB::table('translations')->insert($translations);
                $seeded += $currentBatchSize;
                $bar->advance();
            }

            DB::commit();
            $bar->finish();

            $duration = round(microtime(true) - $startTime, 2);
            $perSecond = round($count / $duration);

            $this->newLine();
            $this->info("Successfully seeded {$seeded} translations!");
            $this->info("Time taken: {$duration} seconds");
            $this->info("Rate: {$perSecond} records/second");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $bar->finish();
            $this->newLine();
            $this->error('Failed to seed translations: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }

    /**
     * Generate a unique translation key
     */
    protected function generateKey(int $index): string
    {
        $prefix = $this->keyPrefixes[array_rand($this->keyPrefixes)];
        $suffix = $this->keySuffixes[array_rand($this->keySuffixes)];

        return "{$prefix}.{$suffix}.{$index}";
    }

    /**
     * Generate sample translation content
     */
    protected function generateContent(): string
    {
        $templates = [
            'Welcome to our application',
            'Please enter your credentials',
            'Your request has been processed',
            'An error occurred, please try again',
            'Click here to continue',
            'Save your changes',
            'Cancel this operation',
            'Confirm your action',
            'Loading data, please wait',
            'Successfully completed',
        ];

        return $templates[array_rand($templates)];
    }
}
