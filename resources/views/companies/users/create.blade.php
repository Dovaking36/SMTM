@extends('layouts.app')

@section('content')
<a href="{{ route('company.show') }}" class="text-sm text-blue-600 underline">&larr; К компании</a>

<h1 class="text-lg font-semibold mb-2 mt-3">Добавить пользователя по email</h1>
<p class="text-sm text-gray-600 mb-4">Пользователь должен самостоятельно зарегистрироваться на сайте. Пароль создавать не нужно — он уже есть у пользователя.</p>

<form method="POST" action="{{ route('company.users.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
    @csrf

    <div>
        <label for="email" class="block text-sm mb-1">Email зарегистрированного пользователя *</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="role" class="block text-sm mb-1">Роль *</label>
        <select id="role" name="role" required class="w-full border rounded px-3 py-2">
            <option value="user" @selected(old('role') === 'user')>Клиент (user)</option>
            <option value="agent" @selected(old('role') === 'agent')>Работник / агент (agent)</option>
        </select>
    </div>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Добавить</button>
</form>
@endsection
