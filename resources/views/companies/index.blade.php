@extends('layouts.app')

@section('title', 'Компании · SMTM')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Администрирование</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Компании</h1>
            <p class="mt-2 text-sm text-slate-500">Компании, пользователи и обращения в системе.</p>
        </div>
        <a href="{{ route('companies.create') }}" class="inline-flex items-center justify-center gap-2 self-start rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:self-auto">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            Новая компания
        </a>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Список компаний</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ $companies->count() }} в списке</p>
            </div>
        </div>

        <div class="hidden grid-cols-12 gap-4 bg-slate-50 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 sm:grid">
            <span class="col-span-5">Компания</span>
            <span class="col-span-2">Статус</span>
            <span class="col-span-2">Пользователи</span>
            <span class="col-span-2">Заявки</span>
            <span class="col-span-1"></span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($companies as $company)
                <div class="grid grid-cols-2 gap-x-4 gap-y-4 px-5 py-4 transition hover:bg-slate-50/70 sm:grid-cols-12 sm:items-center">
                    <div class="col-span-2 flex min-w-0 items-center gap-3 sm:col-span-5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">
                            {{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $company->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Рабочее пространство</p>
                        </div>
                    </div>

                    <div class="col-span-1 flex flex-col gap-1 sm:col-span-2">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:hidden">Статус</span>
                        <span @class([
                            'inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $company->is_active,
                            'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $company->is_active,
                        ])>
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $company->is_active ? 'Активна' : 'Неактивна' }}
                        </span>
                    </div>

                    <div class="col-span-1 sm:col-span-2">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:hidden">Пользователи</span>
                        <p class="mt-1 text-sm font-medium text-slate-700 sm:mt-0">{{ $company->users_count }}</p>
                    </div>

                    <div class="col-span-1 sm:col-span-2">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:hidden">Заявки</span>
                        <p class="mt-1 text-sm font-medium text-slate-700 sm:mt-0">{{ $company->tickets_count }}</p>
                    </div>

                    <div class="col-span-1 flex justify-end sm:col-span-1">
                        <a href="{{ route('companies.edit', $company) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700" aria-label="Изменить компанию {{ $company->name }}">
                            Изменить
                        </a>
                    </div>
                </div>
            @empty
                <div class="px-5 py-14 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                            <path d="M4 20.25h16M6.5 20V5.75A1.75 1.75 0 0 1 8.25 4h7.5a1.75 1.75 0 0 1 1.75 1.75V20M9 8h6M9 11.5h6M9 15h2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-sm font-semibold text-slate-900">Компаний пока нет</h3>
                    <p class="mt-1 text-sm text-slate-500">Создайте первую компанию, чтобы начать работу.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
