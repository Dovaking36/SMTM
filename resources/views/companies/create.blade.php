@extends('layouts.app')

@section('content')
<a href="{{ route('companies.index') }}" class="text-sm text-blue-600 underline">&larr; К списку компаний</a>

<h1 class="text-lg font-semibold mb-4 mt-3">Новая компания</h1>

<form method="POST" action="{{ route('companies.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
    @csrf

    <div>
        <label for="name" class="block text-sm mb-1">Название *</label>
        <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" class="w-full border rounded px-3 py-2">
    </div>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Создать</button>
    <a href="{{ route('companies.index') }}" class="ml-2 text-sm text-gray-600 underline">Отмена</a>
</form>
@endsection
