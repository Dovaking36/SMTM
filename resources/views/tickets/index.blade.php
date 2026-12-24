@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Service desk</p>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-3xl font-semibold tracking-tight text-slate-950">Заявки</h1>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-medium text-slate-600">
                    {{ $tickets->total() }} всего
                </span>
            </div>
            <p class="mt-2 text-sm text-slate-500">Обращения и их текущий статус в одном месте.</p>
        </div>

        <a href="{{ route('tickets.create') }}" class="inline-flex items-center justify-center gap-2 self-start rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:self-auto">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            Новая заявка
        </a>
    </div>

    @if ($tickets->isEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                    <path d="M7.5 3.75h6l4.75 4.75v11.75H7.5a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    <path d="M13.25 3.75V9h5M9 13h7M9 16.5h5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h2 class="mt-4 text-base font-semibold text-slate-900">Заявок пока нет</h2>
            <p class="mt-1 text-sm text-slate-500">Создайте первую заявку — она появится здесь.</p>
            <a href="{{ route('tickets.create') }}" class="mt-5 inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                Создать заявку
            </a>
        </section>
    @else
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Все обращения</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Сначала показаны недавно созданные</p>
                </div>
                <p class="text-xs font-medium text-slate-500">
                    Показано {{ $tickets->firstItem() }}–{{ $tickets->lastItem() }} из {{ $tickets->total() }}
                </p>
            </div>

            <div class="hidden grid-cols-12 gap-3 bg-slate-50 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 lg:grid">
                <span class="col-span-4">Заявка</span>
                <span class="col-span-2">Статус</span>
                <span class="col-span-1">Приоритет</span>
                <span class="col-span-2">Заявитель</span>
                <span class="col-span-2">Исполнитель</span>
                <span class="col-span-1">Создана</span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($tickets as $ticket)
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

                    <a href="{{ route('tickets.show', $ticket) }}" class="grid grid-cols-12 gap-x-3 gap-y-4 px-5 py-4 transition hover:bg-slate-50/80 focus:bg-slate-50 focus:outline-none">
                        <div class="col-span-12 min-w-0 lg:col-span-4">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-blue-700">{{ $ticket->ticket_number }}</span>
                            </div>
                            <p class="mt-1 truncate text-sm font-semibold text-slate-900">{{ $ticket->title }}</p>
                        </div>

                        <div class="col-span-6 flex flex-col gap-1 lg:col-span-2">
                            <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 lg:hidden">Статус</span>
                            <span class="inline-flex w-fit items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusClasses }}">
                                {{ $ticket->status?->name ?? 'Без статуса' }}
                            </span>
                        </div>

                        <div class="col-span-6 flex flex-col gap-1 lg:col-span-1">
                            <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 lg:hidden">Приоритет</span>
                            <span class="inline-flex items-center gap-1.5 text-sm font-medium {{ $priorityClasses }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $ticket->priority?->name ?? '—' }}
                            </span>
                        </div>

                        <div class="col-span-6 min-w-0 lg:col-span-2">
                            <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 lg:hidden">Заявитель</span>
                            <p class="mt-1 truncate text-sm text-slate-700 lg:mt-0">{{ $ticket->requester?->name ?? '—' }}</p>
                        </div>

                        <div class="col-span-6 min-w-0 lg:col-span-2">
                            <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 lg:hidden">Исполнитель</span>
                            <p class="mt-1 truncate text-sm text-slate-700 lg:mt-0">{{ $ticket->assignee?->name ?? 'Не назначен' }}</p>
                        </div>

                        <div class="col-span-12 flex items-center justify-between text-xs text-slate-500 lg:col-span-1 lg:flex-col lg:items-start lg:justify-center lg:gap-0.5">
                            <span class="font-medium text-slate-400 lg:hidden">Создана</span>
                            <span>{{ $ticket->created_at?->format('d.m.Y') }}</span>
                            <span class="lg:text-[11px]">{{ $ticket->created_at?->format('H:i') }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            @if ($tickets->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $tickets->links() }}
                </div>
            @endif
        </section>
    @endif
</div>
@endsection
