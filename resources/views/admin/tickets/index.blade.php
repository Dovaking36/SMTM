@extends('layouts.app')

@section('title', 'Все заявки · SMTM')

@section('content')
<div class="space-y-6">
    @include('admin.partials.nav')

    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Администрирование</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Все заявки</h1>
        <p class="mt-2 text-sm text-slate-500">Заявки всех компаний с фильтрами по компании, статусу и приоритету и сортировкой по статусу или приоритету — фильтры работают и по всем компаниям сразу.</p>
    </div>

    <form method="GET" action="{{ route('admin.tickets.index') }}" class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
        <div>
            <label for="company_id" class="mb-1.5 block text-xs font-medium text-slate-600">Компания</label>
            <select id="company_id" name="company_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <option value="">Все компании</option>
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status_id" class="mb-1.5 block text-xs font-medium text-slate-600">Статус</label>
            <select id="status_id" name="status_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <option value="">Все статусы</option>
                @if ($companyId === null)
                    @foreach ($statuses->groupBy('company.name') as $companyName => $companyStatuses)
                        <optgroup label="{{ $companyName }}">
                            @foreach ($companyStatuses as $status)
                                <option value="{{ $status->id }}" @selected(request('status_id') == $status->id)>{{ $status->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                @else
                    @foreach ($statuses as $status)
                        <option value="{{ $status->id }}" @selected(request('status_id') == $status->id)>{{ $status->name }}</option>
                    @endforeach
                @endif
            </select>
        </div>
        <div>
            <label for="priority_id" class="mb-1.5 block text-xs font-medium text-slate-600">Приоритет</label>
            <select id="priority_id" name="priority_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <option value="">Все приоритеты</option>
                @if ($companyId === null)
                    @foreach ($priorities->groupBy('company.name') as $companyName => $companyPriorities)
                        <optgroup label="{{ $companyName }}">
                            @foreach ($companyPriorities as $priority)
                                <option value="{{ $priority->id }}" @selected(request('priority_id') == $priority->id)>{{ $priority->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                @else
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->id }}" @selected(request('priority_id') == $priority->id)>{{ $priority->name }}</option>
                    @endforeach
                @endif
            </select>
        </div>
        <div>
            <label for="sort" class="mb-1.5 block text-xs font-medium text-slate-600">Сортировка</label>
            <select id="sort" name="sort" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <option value="">По умолчанию (сначала новые)</option>
                <option value="priority_desc" @selected(request('sort') === 'priority_desc')>Приоритет: сначала высокий</option>
                <option value="priority_asc" @selected(request('sort') === 'priority_asc')>Приоритет: сначала низкий</option>
                <option value="status_asc" @selected(request('sort') === 'status_asc')>Статус: по порядку</option>
                <option value="status_desc" @selected(request('sort') === 'status_desc')>Статус: обратный порядок</option>
            </select>
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4 lg:justify-end">
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Показать
            </button>
            <a href="{{ route('admin.tickets.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                Сбросить
            </a>
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Заявки</h2>
                <p class="mt-0.5 text-xs text-slate-500">Показано {{ $tickets->firstItem() ?? 0 }}–{{ $tickets->lastItem() ?? 0 }} из {{ $tickets->total() }}</p>
            </div>
        </div>

        <div class="hidden grid-cols-12 gap-3 bg-slate-50 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 xl:grid">
            <span class="col-span-2">Заявка</span>
            <span class="col-span-2">Компания</span>
            <span class="col-span-2">Заявитель</span>
            <span class="col-span-2">Исполнитель</span>
            <span class="col-span-1">Статус</span>
            <span class="col-span-1">Приоритет</span>
            <span class="col-span-2">Создана</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($tickets as $ticket)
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

                <a href="{{ route('admin.tickets.show', $ticket) }}" class="grid grid-cols-2 gap-x-4 gap-y-4 px-5 py-4 transition hover:bg-slate-50/70 focus:bg-slate-50 focus:outline-none sm:grid-cols-4 xl:grid-cols-12 xl:items-center">
                    <div class="col-span-2 min-w-0 xl:col-span-2">
                        <span class="font-mono text-xs font-semibold text-blue-700">{{ $ticket->ticket_number }}</span>
                        <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $ticket->title }}</p>
                    </div>
                    <div class="col-span-2 min-w-0">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 xl:hidden">Компания</span>
                        <p class="mt-1 truncate text-sm text-slate-700 xl:mt-0">{{ $ticket->company?->name ?? '—' }}</p>
                    </div>
                    <div class="col-span-2 min-w-0 xl:col-span-2">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 xl:hidden">Заявитель</span>
                        <p class="mt-1 truncate text-sm text-slate-700 xl:mt-0">{{ $ticket->requester?->name ?? '—' }}</p>
                    </div>
                    <div class="col-span-2 min-w-0 xl:col-span-2">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 xl:hidden">Исполнитель</span>
                        <p class="mt-1 truncate text-sm text-slate-700 xl:mt-0">{{ $ticket->assignee?->name ?? '—' }}</p>
                    </div>
                    <div class="col-span-1 flex flex-col gap-1 xl:col-span-1">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 xl:hidden">Статус</span>
                        <span class="inline-flex w-fit items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $statusClasses }}">
                            {{ $ticket->status?->name ?? '—' }}
                        </span>
                    </div>
                    <div class="col-span-1 flex flex-col gap-1 xl:col-span-1">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 xl:hidden">Приоритет</span>
                        <span class="inline-flex items-center gap-1.5 text-sm font-medium {{ $priorityClasses }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $ticket->priority?->name ?? '—' }}
                        </span>
                    </div>
                    <div class="col-span-2 text-xs text-slate-500 xl:col-span-2">
                        <span class="font-medium text-slate-400 xl:hidden">Создана · </span>
                        {{ $ticket->created_at?->format('d.m.Y H:i') }}
                    </div>
                </a>
            @empty
                <div class="px-5 py-14 text-center">
                    <h3 class="text-sm font-semibold text-slate-900">Заявок пока нет</h3>
                    <p class="mt-1 text-sm text-slate-500">Попробуйте изменить фильтры.</p>
                </div>
            @endforelse
        </div>

        @if ($tickets->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $tickets->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
