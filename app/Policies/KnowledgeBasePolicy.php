<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Models\KnowledgeBaseArticle;
use App\Models\User;

class KnowledgeBasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, KnowledgeBaseArticle $article): bool
    {
        if ((int) $article->company_id !== (int) $user->company_id) {
            return false;
        }

        if ($user->isStaff()) {
            return true;
        }

        return $article->status === ArticleStatus::Published->value && $article->is_public;
    }

    public function manage(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, KnowledgeBaseArticle $article): bool
    {
        return $user->isStaff() && (int) $article->company_id === (int) $user->company_id;
    }
}
