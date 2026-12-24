@extends('layouts.app')

@section('content')
<a href="{{ route('companies.index') }}" class="text-sm text-blue-600 underline">&larr; К списку компаний</a>

<h1 class="text-lg font-semibold mb-4 mt-3">Компания «{{ $company->name }}»</h1>

<form method="POST" action="{{ route('companies.update', $company) }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
    @csrf
    @method('PATCH')

    <div>
        <label for="name" class="block text-sm mb-1">Название *</label>
        <input id="name" name="name" value="{{ old('name', $company->name) }}" required maxlength="150" class="w-full border rounded px-3 py-2">
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1"
               @checked($company->is_active)
               @disabled($company->id === auth()->user()->company_id)>
        <span>Компания активна</span>
    </label>

    @if ($company->id === auth()->user()->company_id)
        <p class="text-xs text-gray-500">Это ваша компания — деактивировать её нельзя.</p>
    @endif

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Сохранить</button>
</form>
@endsection
