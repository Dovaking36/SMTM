@extends('layouts.app')

@section('title', 'Профиль · SMTM')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Аккаунт</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Профиль</h1>
        <p class="mt-2 text-sm text-slate-500">Имя, контакты, отдел и пароль вашей учётной записи.</p>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PATCH')

        <div class="space-y-5 p-5 sm:p-7">
            <div>
                <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Имя <span class="text-rose-600">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                @error('name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" value="{{ $user->email }}" disabled
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500 outline-none">
                <p class="mt-1.5 text-xs text-slate-500">Email изменить нельзя — он используется для входа.</p>
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm font-medium text-slate-700">Телефон</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}"
                       placeholder="+7 (900) 000-00-00"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                @error('phone')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            @if ($user->company_id !== null)
                <div>
                    <label for="department_id" class="mb-1.5 block text-sm font-medium text-slate-700">Отдел</label>
                    <select id="department_id" name="department_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                        <option value="">Без отдела</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id', $user->department_id) == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                    @error('department_id')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </div>

        <div class="flex justify-end border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-7">
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Сохранить
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('profile.update') }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PATCH')

        <div class="border-b border-slate-200 px-5 py-4 sm:px-7">
            <h2 class="text-sm font-semibold text-slate-900">Смена пароля</h2>
            <p class="mt-0.5 text-xs text-slate-500">Оставьте поля пустыми, если пароль менять не нужно.</p>
        </div>

        <div class="space-y-5 p-5 sm:p-7">
            <div>
                <label for="current_password" class="mb-1.5 block text-sm font-medium text-slate-700">Текущий пароль</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                @error('current_password')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Новый пароль</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Повторите пароль</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                </div>
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:px-7">
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Сменить пароль
            </button>
        </div>
    </form>
</div>
@endsection
