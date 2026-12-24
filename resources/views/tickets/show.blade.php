@extends('layouts.app')

@section('title', $ticket->ticket_number . ' · SMTM')

@section('content')
@php
    $ticketStatusClasses = match ($ticket->status?->name) {
        'New' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'Open' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'In Progress' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'Pending' => 'bg-orange-50 text-orange-700 ring-orange-600/20',
        'Resolved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'Closed', 'Cancelled' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        default => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    };
    $ticketPriorityClasses = match ($ticket->priority?->level) {
        4 => 'text-rose-700',
        3 => 'text-orange-700',
        default => 'text-slate-600',
    };
    $responseOverdue = $ticket->first_response_due_at !== null
        && $ticket->first_response_at === null
        && $ticket->first_response_due_at->isPast();
    $resolutionOverdue = $ticket->resolution_due_at !== null
        && $ticket->resolved_at === null
        && $ticket->resolution_due_at->isPast();
@endphp

<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
            <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Все заявки
    </a>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="p-5 sm:p-7">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-md bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700">{{ $ticket->ticket_number }}</span>
                <span @class([
                    'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                    $ticketStatusClasses,
                ])>
                    {{ $ticket->status?->name ?? 'Без статуса' }}
                </span>
                <span class="ml-auto inline-flex items-center gap-2 text-xs text-slate-500">
                    Создана {{ $ticket->created_at?->format('d.m.Y в H:i') }}
                </span>
            </div>

            <div class="mt-4 flex items-start justify-between gap-4">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $ticket->title }}</h1>
                @can('update', $ticket)
                    <a href="{{ route('tickets.edit', $ticket) }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:text-blue-700">
                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none">
                            <path d="m4.5 15.5 1-4L14 3a1.8 1.8 0 0 1 2.5 0l.5.5a1.8 1.8 0 0 1 0 2.5L8.5 14.5l-4 1Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        </svg>
                        Редактировать
                    </a>
                @endcan
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <span class="inline-flex items-center gap-2 font-medium {{ $ticketPriorityClasses }}">
                    <span class="h-2 w-2 rounded-full bg-current"></span>
                    Приоритет: {{ $ticket->priority?->name ?? '—' }}
                </span>
                @if ($ticket->category)
                    <span class="text-slate-500">Категория: <span class="font-medium text-slate-700">{{ $ticket->category->name }}</span></span>
                @endif
            </div>
        </div>

        <dl class="grid gap-px border-t border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-3">
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Заявитель</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->requester?->name ?? '—' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Исполнитель</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->assignee?->name ?? 'Не назначен' }}</dd>
            </div>
            <div class="bg-white px-5 py-4 sm:px-7">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Категория / отдел</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->category?->name ?? '—' }} / {{ $ticket->department?->name ?? '—' }}</dd>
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
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">SLA-политика</dt>
                <dd class="mt-1 text-sm font-medium text-slate-800">{{ $ticket->slaPolicy?->name ?? '—' }}</dd>
            </div>
            @if ($ticket->first_response_due_at !== null)
                <div class="bg-white px-5 py-4 sm:px-7">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Дедлайн ответа</dt>
                    <dd class="mt-1 flex items-center gap-2 text-sm font-medium {{ $responseOverdue ? 'text-rose-700' : 'text-slate-800' }}">
                        {{ $ticket->first_response_due_at->format('d.m.Y H:i') }}
                        @if ($responseOverdue)
                            <span class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">Просрочено</span>
                        @endif
                    </dd>
                </div>
            @endif
            @if ($ticket->resolution_due_at !== null)
                <div class="bg-white px-5 py-4 sm:px-7">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Дедлайн решения</dt>
                    <dd class="mt-1 flex items-center gap-2 text-sm font-medium {{ $resolutionOverdue ? 'text-rose-700' : 'text-slate-800' }}">
                        {{ $ticket->resolution_due_at->format('d.m.Y H:i') }}
                        @if ($resolutionOverdue)
                            <span class="inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">Просрочено</span>
                        @endif
                    </dd>
                </div>
            @endif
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

    @can('updateStatus', $ticket)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Сменить статус</h2>
                    <p class="mt-1 text-sm text-slate-500">Изменение будет записано от имени {{ auth()->user()->name }}.</p>
                </div>
                <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf
                    @method('PATCH')
                    <div class="min-w-52">
                        <label for="status_id" class="mb-1.5 block text-xs font-medium text-slate-600">Статус</label>
                        <select id="status_id" name="status_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->id }}" @selected($status->id === $ticket->status_id)>{{ $status->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Сохранить
                    </button>
                </form>
            </div>
        </section>
    @endcan

    @can('assign', $ticket)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Исполнитель</h2>
                    <p class="mt-1 text-sm text-slate-500">Назначьте сотрудника, который займётся заявкой.</p>
                </div>
                <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf
                    @method('PATCH')
                    <div class="min-w-52">
                        <label for="assignee_id" class="mb-1.5 block text-xs font-medium text-slate-600">Исполнитель</label>
                        <select id="assignee_id" name="assignee_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                            <option value="" @selected($ticket->assignee_id === null)>Не назначен</option>
                            @foreach ($assignees as $assignee)
                                <option value="{{ $assignee->id }}" @selected($assignee->id === $ticket->assignee_id)>{{ $assignee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Сохранить
                    </button>
                </form>
            </div>
        </section>
    @endcan

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-7">
            <h2 class="text-base font-semibold text-slate-900">Вложения</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $ticket->attachments->count() }} файлов</p>
        </div>

        <ul class="divide-y divide-slate-100 px-5 sm:px-7">
            @forelse ($ticket->attachments as $attachment)
                <li class="flex items-center gap-3 py-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                            <path d="M12.5 6.5 9.75 9.25a2 2 0 1 0 2.83 2.83l3.5-3.5a4 4 0 0 0-5.66-5.66l-5 5a6 6 0 0 0 8.49 8.49l3.5-3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('attachments.show', $attachment) }}" class="block truncate text-sm font-medium text-blue-700 hover:underline">{{ $attachment->file_name }}</a>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $attachment->user?->name }} · {{ $attachment->created_at?->format('d.m.Y H:i') }}</p>
                    </div>
                    <span class="shrink-0 text-xs text-slate-400">{{ $attachment->file_size_human }}</span>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-slate-500">Вложений пока нет.</li>
            @endforelse
        </ul>

        @can('attach', $ticket)
            <form method="POST" action="{{ route('tickets.attachments.store', $ticket) }}" enctype="multipart/form-data" class="space-y-3 border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7">
                @csrf
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <label for="attachments" class="text-sm font-medium text-slate-700">Прикрепить файлы</label>
                    <input id="attachments" name="attachments[]" type="file" multiple required class="text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-blue-700 transition hover:file:bg-blue-100">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Загрузить
                    </button>
                </div>
                <p class="text-xs text-slate-400">До 5 файлов за раз, каждый не больше 10 МБ.</p>
            </form>
        @endcan
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 sm:px-7">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Комментарии</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ $ticket->comments->count() }} в обсуждении</p>
            </div>
            <span class="flex h-9 min-w-9 items-center justify-center rounded-full bg-slate-100 px-2 text-sm font-semibold text-slate-600">
                {{ $ticket->comments->count() }}
            </span>
        </div>

        <div class="divide-y divide-slate-100 px-5 sm:px-7">
            @forelse ($ticket->comments as $comment)
                <article class="flex gap-3 py-5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                            <path d="M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM4.5 16.5a5.5 5.5 0 0 1 11 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <p class="text-sm font-semibold text-slate-900">{{ $comment->user?->name }}</p>
                            <span class="text-xs text-slate-400">{{ $comment->created_at?->format('d.m.Y H:i') }}</span>
                            @if ($comment->is_internal)
                                <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Внутренняя заметка</span>
                            @endif
                        </div>
                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $comment->body }}</p>
                    </div>
                </article>
            @empty
                <p class="py-8 text-center text-sm text-slate-500">Комментариев пока нет.</p>
            @endforelse
        </div>

        @can('comment', $ticket)
            <form method="POST" action="{{ route('tickets.comments', $ticket) }}" class="space-y-4 border-t border-slate-200 bg-slate-50/70 p-5 sm:p-7">
                @csrf
                <div>
                    <label for="body" class="mb-1.5 block text-sm font-medium text-slate-700">Добавить комментарий</label>
                    <textarea id="body" name="body" required rows="4" placeholder="Напишите сообщение..." class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">{{ old('body') }}</textarea>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    @can('viewInternal', $ticket)
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                            <input type="checkbox" name="is_internal" value="1" class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            <span>Внутренняя заметка — не видна заявителю</span>
                        </label>
                    @else
                        <span></span>
                    @endcan
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        Добавить комментарий
                    </button>
                </div>
            </form>
        @endcan
    </section>

    @can('viewHistory', $ticket)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">История изменений</h2>
                <p class="mt-1 text-sm text-slate-500">Действия, выполненные с этой заявкой.</p>
            </div>
            <ul class="space-y-5 border-l border-slate-200 pl-5">
                @forelse ($ticket->history as $entry)
                    <li class="relative">
                        <span class="absolute -left-[1.55rem] top-1 h-3 w-3 rounded-full border-2 border-white bg-blue-500 ring-1 ring-blue-100"></span>
                        <p class="text-xs text-slate-500">
                            {{ $entry->created_at?->format('d.m.Y H:i') }}
                            <span class="mx-1 text-slate-300">·</span>
                            {{ $entry->user?->name }}
                        </p>
                        <p class="mt-1 text-sm text-slate-700">
                            <span class="font-medium">{{ $entry->field_name }}</span>:
                            <span class="text-slate-500">{{ $entry->old_value ?? '—' }}</span>
                            <span class="mx-1 text-slate-400">&rarr;</span>
                            <span class="font-medium text-slate-900">{{ $entry->new_value ?? '—' }}</span>
                        </p>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Записей пока нет.</li>
                @endforelse
            </ul>
        </section>
    @endcan
</div>
@endsection
