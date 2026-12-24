<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SMTM — заявки</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-50 text-gray-900 font-sans">
<div class="max-w-5xl mx-auto p-6">
    <header class="flex items-center justify-between gap-3 mb-6">
        @php
            $currentUser = auth()->user();
            $homeRoute = $currentUser?->isPlatformAdmin()
                ? route('admin.companies.index')
                : ($currentUser?->company_id !== null ? route('tickets.index') : route('companies.create'));
        @endphp
        <a href="{{ $homeRoute }}" class="text-xl font-semibold">SMTM · Service Desk</a>

        <div class="flex items-center gap-3 text-sm">
            @guest
                <a href="{{ route('login') }}" class="underline">Вход</a>
                <a href="{{ route('register') }}" class="px-3 py-2 bg-blue-600 text-white rounded">Регистрация</a>
            @endguest

            @auth
                <span class="text-gray-600">
                    {{ $currentUser->name }}
                    @if ($currentUser->isPlatformAdmin())
                        · платформенный админ
                    @else
                        · {{ $currentUser->role?->name }}{{ $currentUser->company ? ' · '.$currentUser->company->name : '' }}
                    @endif
                </span>

                @if ($currentUser->isPlatformAdmin())
                    <a href="{{ route('admin.companies.index') }}" class="underline">Все компании</a>
                    <a href="{{ route('admin.tickets.index') }}" class="underline">Все заявки</a>
                @elseif ($currentUser->company_id === null)
                    <a href="{{ route('companies.create') }}" class="px-3 py-2 bg-blue-600 text-white rounded">Создать компанию</a>
                @else
                    <a href="{{ route('company.show') }}" class="underline">Моя компания</a>
                    <a href="{{ route('tickets.create') }}" class="px-3 py-2 bg-blue-600 text-white rounded">+ Новая заявка</a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 border rounded">Выйти</button>
                </form>
            @endauth
        </div>
    </header>

    @if (session('status'))
        <div class="mb-4 p-3 bg-green-100 border border-green-300 rounded text-sm">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 border border-red-300 rounded text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <main>
        @yield('content')
    </main>
</div>
</body>
</html>
