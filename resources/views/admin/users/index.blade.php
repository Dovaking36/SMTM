@extends('layouts.app')

@section('title', 'Пользователи · SMTM')

@section('content')
<div class="space-y-6">
    @include('admin.partials.nav')

    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Администрирование</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Пользователи</h1>
        <p class="mt-2 text-sm text-slate-500">Все пользователи системы и их роли.</p>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Роли</h2>
            <p class="mt-0.5 text-xs text-slate-500">Изменения применяются сразу для всех компаний пользователя.</p>
        </div>

        <div class="hidden grid-cols-12 gap-4 bg-slate-50 px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500 sm:grid">
            <span class="col-span-5">Пользователь</span>
            <span class="col-span-3">Компания</span>
            <span class="col-span-4">Роль</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($users as $user)
                <div class="grid grid-cols-1 gap-x-4 gap-y-3 px-5 py-4 transition hover:bg-slate-50/70 sm:grid-cols-12 sm:items-center">
                    <div class="col-span-5 flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-bold text-blue-700">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="col-span-3">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:hidden">Компания</span>
                        <form method="POST" action="{{ route('admin.users.company', $user) }}" class="sm:mt-0">
                            @csrf
                            @method('PATCH')
                            <select name="company_id" onchange="this.form.submit()" aria-label="Компания пользователя {{ $user->email }}"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                <option value="">Без компании</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id }}" @selected($company->id === $user->company_id)>{{ $company->name }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="col-span-4">
                        <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:hidden">Роль</span>
                        @if ($user->id === auth()->id())
                            <p class="mt-1 text-sm text-slate-700 sm:mt-0">{{ $user->role?->label() }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">Собственную роль менять нельзя.</p>
                        @else
                            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex items-center gap-2 sm:mt-0">
                                @csrf
                                @method('PATCH')
                                <select name="role_id" onchange="this.form.submit()" aria-label="Роль пользователя {{ $user->email }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected($role->id === $user->role_id)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-14 text-center">
                    <h3 class="text-sm font-semibold text-slate-900">Пользователей пока нет</h3>
                    <p class="mt-1 text-sm text-slate-500">Здесь появятся зарегистрированные пользователи системы.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
