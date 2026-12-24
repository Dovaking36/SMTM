@extends('layouts.app')

@section('title', 'Компания · SMTM')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        @if (auth()->user()->isAppAdmin())
            <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Все компании
            </a>
        @else
            <a href="{{ route('companies.show', $company) }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                {{ $company->name }}
            </a>
        @endif
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">{{ auth()->user()->isAppAdmin() ? 'Администрирование' : 'Компания' }}</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">{{ $company->name }}</h1>
        <p class="mt-2 text-sm text-slate-500">Измените название или статус компании.</p>
    </div>

    <form method="POST" action="{{ route('companies.update', $company) }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PATCH')

        <div class="space-y-6 p-5 sm:p-7">
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Название компании <span class="text-rose-600">*</span></label>
                <input id="name" name="name" value="{{ old('name', $company->name) }}" required maxlength="150" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <label for="is_active" class="flex cursor-pointer items-start gap-3">
                    <input id="is_active" type="checkbox" name="is_active" value="1"
                           @checked($company->is_active)
                           @disabled($company->id === auth()->user()->company_id)
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-60">
                    <span>
                        <span class="block text-sm font-medium text-slate-800">Компания активна</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Неактивная компания не сможет пользоваться Service Desk.</span>
                    </span>
                </label>
                @if ($company->id === auth()->user()->company_id)
                    <p class="mt-3 border-t border-slate-200 pt-3 text-xs text-slate-500">Это ваша компания — деактивировать её нельзя.</p>
                @endif
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
            <a href="{{ auth()->user()->isAppAdmin() ? route('companies.index') : route('companies.show', $company) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Отмена
            </a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Сохранить изменения
            </button>
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Пользователи компании</h2>
                <p class="mt-0.5 text-xs text-slate-500">Добавьте пользователя по email — он сразу попадёт в компанию.</p>
            </div>
            <a href="{{ route('companies.users', $company) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                Список участников
            </a>
        </div>

        <form method="POST" action="{{ route('companies.users.store', $company) }}" class="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-center">
            @csrf
            <div class="flex-1">
                <label for="user-email" class="mb-1.5 block text-sm font-medium text-slate-700">Email пользователя</label>
                <input id="user-email" name="email" type="email" value="{{ old('email') }}" required
                       placeholder="user@example.com"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            </div>
            <div class="sm:pt-6">
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:w-auto">
                    Добавить
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
