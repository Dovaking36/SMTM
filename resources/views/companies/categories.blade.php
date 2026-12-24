@extends('layouts.app')

@section('title', 'Категории заявок · ' . $company->name . ' · SMTM')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <a href="{{ route('companies.show', $company) }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ $company->name }}
        </a>
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Компания</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Справочники</h1>
        <p class="mt-2 text-sm text-slate-500">Статусы, приоритеты и категории заявок компании.</p>
    </div>

    @include('companies.partials.dictionaries-nav')

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="text-sm font-semibold text-slate-900">Добавить категорию</h2>
            <p class="mt-0.5 text-xs text-slate-500">Категория может входить в родительскую.</p>
        </div>

        <form method="POST" action="{{ route('companies.categories.store', $company) }}" class="space-y-4 p-5 sm:p-6">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Название <span class="text-rose-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" placeholder="Например, Принтеры" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                </div>
                <div>
                    <label for="parent_id" class="mb-1.5 block text-sm font-medium text-slate-700">Родительская категория</label>
                    <select id="parent_id" name="parent_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                        <option value="">Без родителя</option>
                        @foreach ($categories->where('is_active', true) as $category)
                            <option value="{{ $category->id }}" @selected(old('parent_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Описание</label>
                <textarea id="description" name="description" rows="2" maxlength="500" placeholder="Что относится к этой категории?" class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">{{ old('description') }}</textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                        <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    Добавить категорию
                </button>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="text-sm font-semibold text-slate-900">Категории компании</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $categories->count() }} в компании.</p>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($categories as $category)
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold text-slate-900">{{ $category->name }}</p>
                            @if ($category->parent)
                                <span class="text-xs text-slate-400">в «{{ $category->parent->name }}»</span>
                            @endif
                            <span @class([
                                'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset',
                                'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $category->is_active,
                                'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $category->is_active,
                            ])>
                                {{ $category->is_active ? 'Активна' : 'Неактивна' }}
                            </span>
                        </div>
                        @if ($category->description)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $category->description }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-400">Заявок: {{ $category->tickets_count }} · Статей: {{ $category->knowledge_base_articles_count }}</p>
                    </div>
                    <form method="POST" action="{{ route('companies.categories.update', [$company, $category]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $category->is_active ? '0' : '1' }}">
                        <button type="submit" @class([
                            'inline-flex items-center justify-center rounded-lg border px-3.5 py-2 text-xs font-semibold transition',
                            'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50' => $category->is_active,
                            'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' => ! $category->is_active,
                        ])>
                            {{ $category->is_active ? 'Деактивировать' : 'Активировать' }}
                        </button>
                    </form>
                </div>
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-500">Категорий нет — добавьте первую.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
