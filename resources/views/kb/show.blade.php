@extends('layouts.app')

@section('title', $article->title . ' · SMTM')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <a href="{{ route('kb.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            База знаний
        </a>
    </div>

    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-5 sm:p-7">
            <div class="flex flex-wrap items-center gap-2">
                @if ($article->category)
                    <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700 ring-1 ring-inset ring-blue-600/20">{{ $article->category->name }}</span>
                @endif
                @if ($article->status !== App\Enums\ArticleStatus::Published->value)
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">Черновик</span>
                @endif
            </div>
            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">База знаний</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $article->title }}</h1>
            <p class="mt-3 text-xs text-slate-400">
                {{ $article->author?->name }} · обновлена {{ $article->updated_at?->format('d.m.Y H:i') }}
            </p>
        </div>

        <div class="whitespace-pre-line p-5 text-sm leading-7 text-slate-700 sm:p-7">
            {{ $article->content }}
        </div>

        @can('update', $article)
            <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
                <a href="{{ route('kb.edit', $article) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Редактировать
                </a>
                <form method="POST" action="{{ route('kb.publish', $article) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                        {{ $article->status === App\Enums\ArticleStatus::Published->value ? 'Снять с публикации' : 'Опубликовать' }}
                    </button>
                </form>
            </div>
        @endcan
    </article>
</div>
@endsection
