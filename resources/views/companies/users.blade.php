@extends('layouts.app')

@section('title', 'Пользователи компании · SMTM')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        @if (auth()->user()->isAppAdmin())
            <a href="{{ route('companies.edit', $company) }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                К компании
            </a>
        @endif
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Управление</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Пользователи · {{ $company->name }}</h1>
        <p class="mt-2 text-sm text-slate-500">Добавьте пользователя по email — он сразу попадёт в компанию.</p>
    </div>

    <form method="POST" action="{{ route('companies.users.store', $company) }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf

        <div class="space-y-4 p-5 sm:p-7">
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email пользователя <span class="text-rose-600">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       placeholder="user@example.com"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <p class="mt-1.5 text-xs text-slate-500">Пользователь должен иметь аккаунт. После добавления его активной компанией станет «{{ $company->name }}».</p>
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-7">
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                Добавить пользователя
            </button>
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Участники</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ $members->count() }} в компании</p>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($members as $member)
                <div class="flex items-center gap-3 px-5 py-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">
                        {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $member->name }}</p>
                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $member->email }}</p>
                    </div>
                    <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                        {{ $member->role?->label() }}
                    </span>
                </div>
            @empty
                <div class="px-5 py-14 text-center">
                    <h3 class="text-sm font-semibold text-slate-900">Участников пока нет</h3>
                    <p class="mt-1 text-sm text-slate-500">Добавьте первого пользователя по email.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
