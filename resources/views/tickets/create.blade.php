@extends('layouts.app')

@section('title', 'Новая заявка · SMTM')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-700">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                <path d="M15.5 10h-11m0 0 4.5-4.5M4.5 10l4.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Все заявки
        </a>
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.18em] text-blue-600">Новое обращение</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">Новая заявка</h1>
        <p class="mt-2 text-sm text-slate-500">Опишите проблему или запрос — команда поддержки поможет вам.</p>
    </div>

    <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        @csrf

        <div class="space-y-6 p-5 sm:p-7">
            <div>
                <h2 class="text-base font-semibold text-slate-900">О заявке</h2>
                <p class="mt-1 text-sm text-slate-500">Поля со звёздочкой обязательны для заполнения.</p>
            </div>

            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">Тема <span class="text-rose-600">*</span></label>
                <input id="title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="Например, не работает принтер" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Описание <span class="text-rose-600">*</span></label>
                <textarea id="description" name="description" required rows="5" placeholder="Что произошло? Когда проблема появилась? Что вы уже пробовали?" class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">{{ old('description') }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="priority_id" class="mb-1.5 block text-sm font-medium text-slate-700">Приоритет <span class="text-rose-600">*</span></label>
                    <select id="priority_id" name="priority_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                        @foreach ($priorities as $priority)
                            <option value="{{ $priority->id }}" @selected(old('priority_id') == $priority->id)>{{ $priority->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category_id" class="mb-1.5 block text-sm font-medium text-slate-700">Категория</label>
                    <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                        <option value="">Выберите категорию</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="department_id" class="mb-1.5 block text-sm font-medium text-slate-700">Отдел</label>
                    <select id="department_id" name="department_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                        <option value="">Выберите отдел</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="sla_policy_id" class="mb-1.5 block text-sm font-medium text-slate-700">SLA-политика</label>
                    <select id="sla_policy_id" name="sla_policy_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                        <option value="">Без SLA</option>
                        @foreach ($policies as $policy)
                            <option value="{{ $policy->id }}" @selected(old('sla_policy_id') == $policy->id)>{{ $policy->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="attachments" class="mb-1.5 block text-sm font-medium text-slate-700">Вложения</label>
                <input id="attachments" name="attachments[]" type="file" multiple class="text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3.5 file:py-2 file:text-sm file:font-semibold file:text-blue-700 transition hover:file:bg-blue-100">
                <p class="mt-1.5 text-xs text-slate-400">До 5 файлов за раз, каждый не больше 10 МБ.</p>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
            <a href="{{ route('tickets.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Отмена
            </a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="none">
                    <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                Создать заявку
            </button>
        </div>
    </form>
</div>
@endsection
