@extends('layouts.app')

@section('content')
<h1 class="text-lg font-semibold mb-4">Регистрация</h1>

<form method="POST" action="{{ route('register.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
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
        <label for="password" class="block text-sm mb-1">Пароль (минимум 8 символов) *</label>
        <input id="password" name="password" type="password" required autocomplete="new-password" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm mb-1">Подтверждение пароля *</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full border rounded px-3 py-2">
    </div>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Зарегистрироваться</button>
    <a href="{{ route('login') }}" class="ml-2 text-sm text-gray-600 underline">Уже есть аккаунт</a>
</form>
@endsection
