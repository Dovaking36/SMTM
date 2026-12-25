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
        <p class="mt-2 text-sm text-slate-500">Добавляйте участников, меняйте роли, деактивируйте и исключайте из компании.</p>
    </div>

    <form method="POST" action="{{ route('companies.users.store', $company) }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf

        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-7">
            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email пользователя <span class="text-rose-600">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       placeholder="user@example.com"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <p class="mt-1.5 text-xs text-slate-500">Пользователь должен уже быть зарегистрирован.</p>
            </div>
            <div>
                <label for="role_id" class="mb-1.5 block text-sm font-medium text-slate-700">Роль в компании <span class="text-rose-600">*</span></label>
                <select id="role_id" name="role_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                    @foreach ($roles->whereIn('name', [\App\Models\Role::USER, \App\Models\Role::EMPLOYEE]) as $role)
                        <option value="{{ $role->id }}" @selected((string) old('role_id') === (string) $role->id)>{{ $role->label() }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-500">Пароль пользователя не меняется.</p>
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
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">
                            {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $member->name }}</p>
                                @if ($member->is(auth()->user()))
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-700 ring-1 ring-inset ring-blue-600/20">Вы</span>
                                @endif
                                @if (! $member->is_active)
                                    <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 ring-1 ring-inset ring-rose-600/20">Неактивен</span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $member->email }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($member->isAppAdmin() || $member->is(auth()->user()))
                            <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                {{ $member->role?->label() }}
                            </span>
                        @else
                            <form method="POST" action="{{ route('companies.users.update', [$company, $member->id]) }}">
                                @csrf
                                @method('PATCH')
                                <select name="role_id" onchange="this.form.submit()" aria-label="Роль пользователя {{ $member->email }}"
                                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected($role->id === $member->role_id)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif

                        @if (! $member->is(auth()->user()) && ! $member->isAppAdmin())
                            <form method="POST" action="{{ route('companies.users.active', [$company, $member->id]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $member->is_active ? '0' : '1' }}">
                                <button type="submit" @class([
                                    'inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
                                    'border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50' => $member->is_active,
                                    'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' => ! $member->is_active,
                                ])>
                                    {{ $member->is_active ? 'Деактивировать' : 'Активировать' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('companies.users.destroy', [$company, $member->id]) }}" onsubmit="return confirm({{ Illuminate\Support\Js::from('Исключить '.$member->email.' из компании?') }})">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                    Исключить
                                </button>
                            </form>
                        @endif
                    </div>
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
