@extends('layouts.app')

@section('content')
<a href="{{ route('company.show') }}" class="text-sm text-blue-600 underline">&larr; К компании</a>

<h1 class="text-lg font-semibold mb-4 mt-3">Добавить пользователя</h1>

<form method="POST" action="{{ route('company.users.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
    @csrf

    <div>
        <label for="name" class="block text-sm mb-1">Имя *</label>
        <input id="name" name="name" value="{{ old('name') }}" required maxlength="150" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="email" class="block text-sm mb-1">Email *</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="role" class="block text-sm mb-1">Роль *</label>
        <select id="role" name="role" required class="w-full border rounded px-3 py-2">
            <option value="user" @selected(old('role') === 'user')>Клиент (user)</option>
            <option value="agent" @selected(old('role') === 'agent')>Работник / агент (agent)</option>
        </select>
    </div>

    <div>
        <label for="phone" class="block text-sm mb-1">Телефон</label>
        <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="50" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="password" class="block text-sm mb-1">Пароль (минимум 8 символов) *</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm mb-1">Подтверждение пароля *</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full border rounded px-3 py-2">
    </div>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Добавить</button>
</form>
@endsection
