<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Models\KnowledgeBaseArticle;
use Illuminate\Support\Arr;
use InvalidArgumentException;

class KnowledgeBaseService
{
    /**
     * @param  array{author_id: int, title: string, content: string, category_id?: int|null, status?: string|ArticleStatus|null, is_public?: bool}  $data
     */
    public function create(array $data): KnowledgeBaseArticle
    {
        return KnowledgeBaseArticle::query()->create([
            'category_id' => $data['category_id'] ?? null,
            'author_id' => $data['author_id'],
            'title' => $data['title'],
            'content' => $data['content'],
            'status' => $this->normalizeStatus($data['status'] ?? ArticleStatus::Draft),
            'is_public' => $data['is_public'] ?? false,
        ]);
    }

    /**
     * @param  array{category_id?: int|null, title?: string, content?: string, status?: string|ArticleStatus, is_public?: bool}  $data
     */
    public function update(KnowledgeBaseArticle $article, array $data): KnowledgeBaseArticle
    {
        $attributes = Arr::only($data, ['category_id', 'title', 'content', 'is_public']);

        if (array_key_exists('status', $data)) {
            $attributes['status'] = $this->normalizeStatus($data['status']);
        }

        $article->update($attributes);

        return $article->refresh();
    }

    public function publish(KnowledgeBaseArticle $article, bool $isPublic = true): KnowledgeBaseArticle
    {
        $article->update([
            'status' => ArticleStatus::Published->value,
            'is_public' => $isPublic,
        ]);

        return $article->refresh();
    }

    public function archive(KnowledgeBaseArticle $article): KnowledgeBaseArticle
    {
        $article->update([
            'status' => ArticleStatus::Archived->value,
            'is_public' => false,
        ]);

        return $article->refresh();
    }

    private function normalizeStatus(string|ArticleStatus $status): string
    {
        if ($status instanceof ArticleStatus) {
            return $status->value;
        }

        return ArticleStatus::tryFrom($status)?->value
            ?? throw new InvalidArgumentException("Unsupported article status: {$status}");
    }
}
