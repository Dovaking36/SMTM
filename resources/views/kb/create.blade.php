@extends('layouts.app')

@section('title', 'Новая статья · SMTM')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <a href="{{ route('kb.manage') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Управление статьями
        </a>
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">База знаний</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Новая статья</h1>
        <p class="mt-2 text-sm text-slate-500">Статья сохранится как черновик — опубликуйте её, когда будет готова.</p>
    </div>

    @include('kb.partials.form', [
        'formAction' => route('kb.store'),
        'backUrl' => route('kb.manage'),
    ])
</div>
@endsection
