@extends('layouts.app')

@section('content')
<h1 class="text-lg font-semibold mb-4">Вход</h1>

<form method="POST" action="{{ route('login.store') }}" class="bg-white border rounded p-4 space-y-3 max-w-md">
    @csrf

    <div>
        <label for="email" class="block text-sm mb-1">Email *</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full border rounded px-3 py-2">
    </div>

    <div>
        <label for="password" class="block text-sm mb-1">Пароль *</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full border rounded px-3 py-2">
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
        <span>Запомнить меня</span>
    </label>

    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Войти</button>
</form>
@endsection
