<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\KnowledgeBaseArticle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgeBaseArticle>
 */
class KnowledgeBaseArticleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => null,
            'author_id' => User::factory(),
            'title' => fake()->sentence(5),
            'content' => fake()->paragraphs(3, true),
            'status' => ArticleStatus::Draft->value,
            'is_public' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ArticleStatus::Published->value,
            'is_public' => true,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ArticleStatus::Archived->value,
            'is_public' => false,
        ]);
    }
}
