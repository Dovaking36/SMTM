<?php

namespace App\Http\Controllers;

use App\Enums\ArticleStatus;
use App\Models\KnowledgeBaseArticle;
use App\Models\TicketCategory;
use App\Services\KnowledgeBaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KnowledgeBaseController extends Controller
{
    public function __construct(private readonly KnowledgeBaseService $articles) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', KnowledgeBaseArticle::class);

        $query = $request->string('q')->toString();

        $articles = KnowledgeBaseArticle::query()
            ->visibleToPublic()
            ->with(['category', 'author'])
            ->when($query !== '', fn ($articlesQuery) => $articlesQuery->where(fn ($search) => $search
                ->where('title', 'like', "%{$query}%")
                ->orWhere('content', 'like', "%{$query}%")))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('kb.index', compact('articles', 'query'));
    }

    public function show(KnowledgeBaseArticle $article): View
    {
        Gate::authorize('view', $article);

        $article->load(['category', 'author']);

        return view('kb.show', compact('article'));
    }

    public function manage(Request $request): View
    {
        Gate::authorize('manage', KnowledgeBaseArticle::class);

        $status = $request->string('status')->toString();

        $articles = KnowledgeBaseArticle::query()
            ->with(['category', 'author'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('kb.manage', compact('articles', 'status'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', KnowledgeBaseArticle::class);

        return view('kb.create', [
            'categories' => TicketCategory::active()->orderBy('name')->get(['id', 'parent_id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', KnowledgeBaseArticle::class);

        $user = $request->user();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category_id' => ['nullable', Rule::exists('ticket_categories', 'id')->where(fn ($query) => $query->where('company_id', $user->company_id)->where('is_active', true))],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $article = $this->articles->create([
            'author_id' => $user->id,
            'title' => $data['title'],
            'content' => $data['content'],
            'category_id' => $data['category_id'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
        ]);

        return redirect()
            ->route('kb.show', $article)
            ->with('status', 'Статья сохранена как черновик.');
    }

    public function edit(Request $request, KnowledgeBaseArticle $article): View
    {
        Gate::authorize('update', $article);

        return view('kb.edit', [
            'article' => $article,
            'categories' => TicketCategory::active()->orderBy('name')->get(['id', 'parent_id', 'name']),
        ]);
    }

    public function update(Request $request, KnowledgeBaseArticle $article): RedirectResponse
    {
        Gate::authorize('update', $article);

        $user = $request->user();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category_id' => ['nullable', Rule::exists('ticket_categories', 'id')->where(fn ($query) => $query->where('company_id', $user->company_id)->where('is_active', true))],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $this->articles->update($article, [
            'title' => $data['title'],
            'content' => $data['content'],
            'category_id' => $data['category_id'] ?? null,
            'is_public' => (bool) ($data['is_public'] ?? false),
        ]);

        return redirect()
            ->route('kb.show', $article)
            ->with('status', 'Статья обновлена.');
    }

    public function publish(KnowledgeBaseArticle $article): RedirectResponse
    {
        Gate::authorize('update', $article);

        if ($article->status === ArticleStatus::Published->value) {
            $this->articles->update($article, ['status' => ArticleStatus::Draft->value]);

            return redirect()
                ->route('kb.manage')
                ->with('status', "Статья «{$article->title}» снята с публикации.");
        }

        $this->articles->publish($article, $article->is_public);

        return redirect()
            ->route('kb.manage')
            ->with('status', "Статья «{$article->title}» опубликована.");
    }
}
