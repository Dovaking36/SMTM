@extends('layouts.app')

@section('title', 'Управление статьями · SMTM')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('kb.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                База знаний
            </a>
            <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">База знаний</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Управление статьями</h1>
            <p class="mt-2 text-sm text-slate-500">Черновики, публикации и редактирование.</p>
        </div>
        <a href="{{ route('kb.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            Новая статья
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="divide-y divide-slate-100">
            @forelse ($articles as $article)
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('kb.show', $article) }}" class="text-sm font-semibold text-slate-900 hover:text-blue-700">{{ $article->title }}</a>
                            <span @class([
                                'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset',
                                'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $article->status === App\Enums\ArticleStatus::Published->value,
                                'bg-amber-50 text-amber-700 ring-amber-600/20' => $article->status === App\Enums\ArticleStatus::Draft->value,
                                'bg-slate-100 text-slate-600 ring-slate-500/20' => $article->status === App\Enums\ArticleStatus::Archived->value,
                            ])>
                                {{ $article->status }}
                            </span>
                            @if ($article->is_public)
                                <span class="text-[11px] font-medium text-slate-400">публичная</span>
                            @else
                                <span class="text-[11px] font-medium text-slate-400">внутренняя</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $article->category?->name ?? 'Без категории' }} · {{ $article->author?->name }} · обновлена {{ $article->updated_at?->format('d.m.Y H:i') }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('kb.edit', $article) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                            Редактировать
                        </a>
                        <form method="POST" action="{{ route('kb.publish', $article) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" @class([
                                'inline-flex items-center justify-center rounded-lg border px-3 py-2 text-xs font-semibold transition',
                                'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' => $article->status !== App\Enums\ArticleStatus::Published->value,
                                'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50' => $article->status === App\Enums\ArticleStatus::Published->value,
                            ])>
                                {{ $article->status === App\Enums\ArticleStatus::Published->value ? 'Снять с публикации' : 'Опубликовать' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="px-5 py-12 text-center text-sm text-slate-500">Статей нет — создайте первую.</p>
            @endforelse
        </div>
    </section>

    {{ $articles->links() }}
</div>
@endsection
