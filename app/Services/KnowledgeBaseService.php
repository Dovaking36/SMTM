<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Models\KnowledgeBaseArticle;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\Concerns\InteractsWithCompanyContext;
use Illuminate\Support\Arr;
use InvalidArgumentException;

class KnowledgeBaseService
{
    use InteractsWithCompanyContext;

    /**
     * @param  array{author_id: int, title: string, content: string, category_id?: int|null, status?: string|ArticleStatus|null, is_public?: bool}  $data
     */
    public function create(array $data): KnowledgeBaseArticle
    {
        User::query()->findOrFail($data['author_id']);

        if (($data['category_id'] ?? null) !== null) {
            TicketCategory::query()->findOrFail($data['category_id']);
        }

        return KnowledgeBaseArticle::query()->create([
            'company_id' => $this->companyId(),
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
        $this->ensureSameCompany($article);

        if (($data['category_id'] ?? null) !== null) {
            TicketCategory::query()->findOrFail($data['category_id']);
        }

        $attributes = Arr::only($data, ['category_id', 'title', 'content', 'is_public']);

        if (array_key_exists('status', $data)) {
            $attributes['status'] = $this->normalizeStatus($data['status']);
        }

        $article->update($attributes);

        return $article->refresh();
    }

    public function publish(KnowledgeBaseArticle $article, bool $isPublic = true): KnowledgeBaseArticle
    {
        $this->ensureSameCompany($article);

        $article->update([
            'status' => ArticleStatus::Published->value,
            'is_public' => $isPublic,
        ]);

        return $article->refresh();
    }

    public function archive(KnowledgeBaseArticle $article): KnowledgeBaseArticle
    {
        $this->ensureSameCompany($article);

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
