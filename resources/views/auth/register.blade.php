@extends('layouts.app')

@section('title', 'Регистрация · SMTM')

@section('content')
<div class="mx-auto max-w-md py-4 sm:py-10">
    <div class="mb-6 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-sm">
            <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                <path d="M4.5 13.5v-2a7.5 7.5 0 0 1 15 0v2M4.5 13.5H7a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3v-1a2 2 0 0 1 1.5-2ZM19.5 13.5H17a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h1a3 3 0 0 0 3-3v-1a2 2 0 0 0-1.5-2Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">SMTM Service Desk</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Регистрация</h1>
        <p class="mt-2 text-sm text-slate-500">Создайте аккаунт, затем создайте компанию или дождитесь приглашения по email.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email <span class="text-rose-600">*</span></label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="name@company.com" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Пароль <span class="text-rose-600">*</span></label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <button type="button" data-toggle-password="#password" aria-label="Показать пароль" class="absolute inset-y-0 right-0 flex items-center justify-center px-3.5 text-slate-400 transition hover:text-slate-600 focus:outline-none">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                        <circle cx="12" cy="12" r="2.75" stroke="currentColor" stroke-width="1.6"/>
                    </svg>
                    <svg aria-hidden="true" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="M4 4l16 16M9.9 5.2A9.4 9.4 0 0 1 12 5c5.5 0 9 7 9 7a17.8 17.8 0 0 1-2.6 3.4M6.3 6.6C4.6 8.1 3 12 3 12s3.5 6 9 6c1.3 0 2.5-.3 3.5-.7M12 9.5a2.75 2.75 0 0 1 3.5 3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Минимум 8 символов.</p>
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Повторите пароль <span class="text-rose-600">*</span></label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                <button type="button" data-toggle-password="#password_confirmation" aria-label="Показать пароль" class="absolute inset-y-0 right-0 flex items-center justify-center px-3.5 text-slate-400 transition hover:text-slate-600 focus:outline-none">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                        <circle cx="12" cy="12" r="2.75" stroke="currentColor" stroke-width="1.6"/>
                    </svg>
                    <svg aria-hidden="true" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path d="M4 4l16 16M9.9 5.2A9.4 9.4 0 0 1 12 5c5.5 0 9 7 9 7a17.8 17.8 0 0 1-2.6 3.4M6.3 6.6C4.6 8.1 3 12 3 12s3.5 6 9 6c1.3 0 2.5-.3 3.5-.7M12 9.5a2.75 2.75 0 0 1 3.5 3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            Зарегистрироваться
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Уже есть аккаунт?
        <a href="{{ route('login') }}" class="font-medium text-blue-600 transition hover:text-blue-700">Войти</a>
    </p>
</div>

@include('partials.password-toggle')
@endsection
