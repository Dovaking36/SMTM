@extends('layouts.app')

@section('content')
<h1 class="text-lg font-semibold mb-4">Создать компанию</h1>

<p class="text-sm text-gray-600 mb-4">Вы станете владельцем и администратором новой компании и сможете добавлять в неё клиентов и агентов по их email.</p>
<p class="text-sm text-gray-600 mb-4">Если вас уже добавили в существующую компанию, свою компанию создавать не нужно — просто обновите страницу заявок.</p>

<form method="POST" action="{{ route('companies.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
    @csrf

    <div>
        <label for="name" class="block text-sm mb-1">Название компании *</label>
        <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" autofocus class="w-full border rounded px-3 py-2">
    </div>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Создать</button>
</form>
@endsection
