@extends('layouts.app')

@section('title', $ticket->ticket_number . ' · SMTM')

@section('content')
@php
    $statusClasses = match ($ticket->status?->name) {
        'New' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'Open' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'In Progress' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'Pending' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'Resolved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'Closed', 'Cancelled' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        default => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    };
    $priorityClasses = match ($ticket->priority?->level) {
        4 => 'text-rose-700',
        3 => 'text-orange-700',
        default => 'text-slate-600',
    };
@endphp

<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('admin.tickets.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
            <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Ко всем заявкам
    </a>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="p-5 sm:p-7">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Заявка · {{ $ticket->ticket_number }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-600/20">
                    {{ $ticket->company?->name ?? 'Компания не указана' }}
                </span>
                <span @class([
                    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset',
                    $statusClasses,
                ])>
                    {{ $ticket->status?->name ?? 'Без статуса' }}
                </span>
            </div>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $ticket->title }}</h1>
            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <span class="inline-flex items-center gap-2 font-medium {{ $priorityClasses }}">
                    <span class="h-2 w-2 rounded-full bg-current"></span>
                    Приоритет: {{ $ticket->priority?->name ?? '—' }}
                </span>
                <span class="text-slate-500">Создана {{ $ticket->created_at?->format('d.m.Y H:i') ?? '—' }}</span>
            </div>
        </div>

        <dl class="grid gap-px border-t border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-3">
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Заявитель</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->requester?->name ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Исполнитель</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->assignee?->name ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Категория / отдел</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->category?->name ?? '—' }} / {{ $ticket->department?->name ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">SLA-политика</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->slaPolicy?->name ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Дедлайн ответа</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->first_response_due_at?->format('d.m.Y H:i') ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Дедлайн решения</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->resolution_due_at?->format('d.m.Y H:i') ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Первый ответ</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->first_response_at?->format('d.m.Y H:i') ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Решена</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->resolved_at?->format('d.m.Y H:i') ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Закрыта</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->closed_at?->format('d.m.Y H:i') ?? '—' }}</dd>
            </div>
        </dl>

        <div class="border-t border-slate-200 px-5 py-5 sm:px-7 sm:py-6">
            <h2 class="text-sm font-semibold text-slate-900">Описание</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $ticket->description }}</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-7">
            <h2 class="text-base font-semibold text-slate-900">Комментарии</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $ticket->comments->count() }} в обсуждении</p>
        </div>
        <div class="divide-y divide-slate-100 px-5 sm:px-7">
            @forelse ($ticket->comments as $comment)
                <article class="py-4">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <p class="text-sm font-semibold text-slate-900">{{ $comment->user?->name ?? 'Пользователь не указан' }}</p>
                        <span class="text-xs text-slate-400">{{ $comment->created_at?->format('d.m.Y H:i') }}</span>
                        @if ($comment->is_internal)
                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Внутренний комментарий</span>
                        @endif
                    </div>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $comment->body }}</p>
                </article>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Комментариев пока нет.</p>
            @endforelse
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-7">
            <h2 class="text-base font-semibold text-slate-900">Вложения</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $ticket->attachments->count() }} файлов</p>
        </div>
        <ul class="divide-y divide-slate-100 px-5 sm:px-7">
            @forelse ($ticket->attachments as $attachment)
                <li class="py-4">
                    <p class="text-sm font-medium text-slate-800">{{ $attachment->file_name }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $attachment->user?->name ?? 'Пользователь не указан' }} · {{ $attachment->created_at?->format('d.m.Y H:i') }}
                    </p>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-slate-500">Вложений пока нет.</li>
            @endforelse
        </ul>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-7">
            <h2 class="text-base font-semibold text-slate-900">История изменений</h2>
            <p class="mt-0.5 text-xs text-slate-500">Действия, выполненные с этой заявкой.</p>
        </div>
        <ul class="divide-y divide-slate-100 px-5 sm:px-7">
            @forelse ($ticket->history as $entry)
                <li class="py-4">
                    <p class="text-xs text-slate-500">
                        {{ $entry->created_at?->format('d.m.Y H:i') }}
                        <span class="mx-1 text-slate-300">·</span>
                        {{ $entry->user?->name ?? 'Пользователь не указан' }}
                    </p>
                    <p class="mt-1 text-sm text-slate-700">
                        <span class="font-medium">{{ $entry->field_name }}</span>:
                        <span class="text-slate-500">{{ $entry->old_value ?? '—' }}</span>
                        <span class="mx-1 text-slate-400">&rarr;</span>
                        <span class="font-medium text-slate-900">{{ $entry->new_value ?? '—' }}</span>
                    </p>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-slate-500">Записей в истории пока нет.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
