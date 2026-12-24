@extends('layouts.app')

@section('title', 'База знаний · SMTM')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">База знаний</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Статьи и инструкции</h1>
            <p class="mt-2 text-sm text-slate-500">Ответы на частые вопросы — без создания заявки.</p>
        </div>
        @can('manage', App\Models\KnowledgeBaseArticle::class)
            <a href="{{ route('kb.manage') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                Управление статьями
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('kb.index') }}" class="flex gap-3">
        <input type="search" name="q" value="{{ $query }}" placeholder="Поиск по статьям..." class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
        <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
            Найти
        </button>
    </form>

    <div class="space-y-3">
        @forelse ($articles as $article)
            <a href="{{ route('kb.show', $article) }}" class="block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-200 hover:shadow">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold text-slate-950">{{ $article->title }}</h2>
                    @if ($article->category)
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $article->category->name }}</span>
                    @endif
                </div>
                <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ Str::limit(strip_tags($article->content), 180) }}</p>
                <p class="mt-3 text-xs text-slate-400">
                    {{ $article->author?->name }} · обновлена {{ $article->updated_at?->format('d.m.Y H:i') }}
                </p>
            </a>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Ничего не найдено</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $query !== '' ? 'Попробуйте другой запрос.' : 'Статей пока нет.' }}</p>
            </div>
        @endforelse
    </div>

    {{ $articles->links() }}
</div>
@endsection
