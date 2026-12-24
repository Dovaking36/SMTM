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
    <header class="flex items-center justify-between mb-6">
        <a href="{{ route('tickets.index') }}" class="text-xl font-semibold">SMTM · Service Desk</a>
        <a href="{{ route('tickets.create') }}" class="px-3 py-2 bg-blue-600 text-white rounded">+ Новая заявка</a>
    </header>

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
