@extends('layouts.app')

@section('title', $company->name . ' · SMTM')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        @if (auth()->user()->isAppAdmin())
            <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Все компании
            </a>
        @endif
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Компания</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-3xl font-semibold tracking-tight text-slate-950">{{ $company->name }}</h1>
            <span @class([
                'inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $company->is_active,
                'bg-slate-100 text-slate-600 ring-slate-500/20' => ! $company->is_active,
            ])>
                {{ $company->is_active ? 'Активна' : 'Неактивна' }}
            </span>
        </div>
        <p class="mt-2 text-sm text-slate-500">Управление компанией и её участниками.</p>
    </div>

    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 shadow-sm sm:grid-cols-3">
        <div class="bg-white px-5 py-5 sm:px-6">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Участники</dt>
            <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">{{ $company->members_count }}</dd>
        </div>
        <div class="bg-white px-5 py-5 sm:px-6">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Все заявки</dt>
            <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">{{ $company->tickets_count }}</dd>
        </div>
        <div class="bg-white px-5 py-5 sm:px-6">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Открытые заявки</dt>
            <dd class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">{{ $openTicketsCount }}</dd>
        </div>
    </dl>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <h2 class="text-sm font-semibold text-slate-900">Управление</h2>
        </div>
        <div class="grid gap-px bg-slate-200 sm:grid-cols-2">
            <a href="{{ route('companies.edit', $company) }}" class="group flex items-center gap-4 bg-white px-5 py-5 transition hover:bg-slate-50/70 sm:px-6">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="none">
                        <path d="m4.5 15.5 1-4L14 3a1.8 1.8 0 0 1 2.5 0l.5.5a1.8 1.8 0 0 1 0 2.5L8.5 14.5l-4 1Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block text-sm font-semibold text-slate-900">Настройки компании</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Название и статус компании.</span>
                </span>
            </a>
            <a href="{{ route('companies.users', $company) }}" class="group flex items-center gap-4 bg-white px-5 py-5 transition hover:bg-slate-50/70 sm:px-6">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="none">
                        <path d="M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM4.5 16.5a5.5 5.5 0 0 1 11 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block text-sm font-semibold text-slate-900">Участники</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Добавление пользователей по email.</span>
                </span>
            </a>
            <a href="{{ route('companies.departments', $company) }}" class="group flex items-center gap-4 bg-white px-5 py-5 transition hover:bg-slate-50/70 sm:px-6">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="none">
                        <path d="M3.5 4.5h13v11h-13zM3.5 8h6.5m-6.5 3.5h6.5M13.5 8h3m-3 3.5h3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block text-sm font-semibold text-slate-900">Отделы</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Структура компании.</span>
                </span>
            </a>
            <a href="{{ route('companies.statuses', $company) }}" class="group flex items-center gap-4 bg-white px-5 py-5 transition hover:bg-slate-50/70 sm:px-6">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-100">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="none">
                        <path d="M4 4.5h12v3H4zM4 10h6v3H4zM12 10h4v3h-4zM4 15.5h6v3H4z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block text-sm font-semibold text-slate-900">Справочники</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Статусы, приоритеты, категории, SLA.</span>
                </span>
            </a>
        </div>
    </section>
</div>
@endsection
