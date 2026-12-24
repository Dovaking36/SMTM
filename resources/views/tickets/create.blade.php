@extends('layouts.app')

@section('content')
<h1 class="text-lg font-semibold mb-4">Новая заявка</h1>

<form method="POST" action="{{ route('tickets.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-2xl">
    @csrf

    <div>
        <label class="block text-sm mb-1">Заголовок *</label>
        <input name="title" value="{{ old('title') }}" required maxlength="255" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label class="block text-sm mb-1">Описание *</label>
        <textarea name="description" required rows="5" class="w-full border rounded px-3 py-2">{{ old('description') }}</textarea>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-sm mb-1">Заявитель {{ auth()->user()->isStaff() ? '*' : '' }}</label>
            @if (auth()->user()->isStaff())
                <select name="requester_id" required class="w-full border rounded px-3 py-2">
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('requester_id', auth()->id()) == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            @else
                <p class="w-full border rounded px-3 py-2 bg-gray-50">{{ auth()->user()->name }}</p>
            @endif
        </div>
        <div>
            <label class="block text-sm mb-1">Приоритет *</label>
            <select name="priority_id" required class="w-full border rounded px-3 py-2">
                @foreach ($priorities as $priority)
                    <option value="{{ $priority->id }}" @selected(old('priority_id') == $priority->id)>{{ $priority->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Категория</label>
            <select name="category_id" class="w-full border rounded px-3 py-2">
                <option value="">—</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Отдел</label>
            <select name="department_id" class="w-full border rounded px-3 py-2">
                <option value="">—</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Создать</button>
    <a href="{{ route('tickets.index') }}" class="ml-2 text-sm text-gray-600 underline">Отмена</a>
</form>
@endsection
