@extends('layouts.app')

@section('title', 'Аккаунт · SMTM')

@section('content')
<div class="mx-auto max-w-md py-4 sm:py-10">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
            <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                <path d="M12 8v4.5m0 3h.01M4 4.5h16v15H4z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h1 class="mt-4 text-lg font-semibold text-slate-950">Вы ещё не добавлены ни в одну компанию</h1>
        <p class="mt-2 text-sm text-slate-500">
            Создайте свою компанию или попросите администратора существующей компании добавить ваш email.
        </p>
        <div class="mt-6 flex flex-col gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('companies.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Создать компанию
            </a>
            <p class="text-sm text-slate-600">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                    Выйти
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
