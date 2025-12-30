<?php

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Translation>
 */
class TranslationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Translation::class;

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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $keyParts = [
            $this->faker->randomElement(['user', 'product', 'order', 'message', 'error', 'button', 'label', 'title']),
            $this->faker->randomElement(['create', 'update', 'delete', 'view', 'list', 'show', 'edit', 'save', 'cancel'])
        ];

        return [
            'key' => implode('.', $keyParts),
            'locale' => $this->faker->randomElement($this->locales),
            'content' => $this->faker->sentence(rand(3, 10)),
            'tag' => $this->faker->randomElement($this->tags),
            'group' => $this->faker->randomElement($this->groups),
            'description' => $this->faker->optional(0.3)->sentence(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
