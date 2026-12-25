@extends('layouts.app')

@section('title', 'Новая компания · SMTM')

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
        @endif
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">{{ auth()->user()->isAppAdmin() ? 'Администрирование' : 'Начало работы' }}</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Новая компания</h1>
        <p class="mt-2 text-sm text-slate-500">Создайте компанию — для неё будут подготовлены статусы, приоритеты и категории заявок.</p>
    </div>

    <form method="POST" action="{{ route('companies.store') }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf
        <div class="p-5 sm:p-7">
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Название компании <span class="text-rose-600">*</span></label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" placeholder="Например, Acme" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
        </div>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
            <a href="{{ auth()->user()->isAppAdmin() ? route('companies.index') : route('account.no-company') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Отмена
            </a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                Создать компанию
            </button>
        </div>
    </form>
</div>
@endsection
