@extends('layouts.app')

@section('title', 'Подтверждение email · SMTM')

@section('content')
<div class="mx-auto max-w-md py-4 sm:py-10">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
            <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                <path d="M4 7.5 12 13l8-5.5M5.5 18h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 18.5 6h-13A1.5 1.5 0 0 0 4 7.5v9A1.5 1.5 0 0 0 5.5 18Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h1 class="mt-4 text-lg font-semibold text-slate-950">Подтвердите email</h1>
        <p class="mt-2 text-sm text-slate-500">
            Мы отправили ссылку подтверждения на <span class="font-medium text-slate-700">{{ auth()->user()->email }}</span>. Перейдите по ссылке из письма, чтобы продолжить.
        </p>
        <p class="mt-3 text-xs text-slate-400">Для адресов <code class="rounded bg-slate-100 px-1 py-0.5">@example.com</code> подтверждение не требуется.</p>

        <div class="mt-6 space-y-3 border-t border-slate-100 pt-5">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Отправить ссылку ещё раз
                </button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                    Выйти
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
