<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_id',
    'category_id',
    'author_id',
    'title',
    'content',
    'status',
    'is_public',
])]
class KnowledgeBaseArticle extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', ArticleStatus::Published->value);
    }

    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->where('status', ArticleStatus::Published->value)->where('is_public', true);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
