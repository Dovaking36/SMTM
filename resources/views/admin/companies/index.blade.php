@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-4">
    <h1 class="text-lg font-semibold">Все компании</h1>
    <a href="{{ route('admin.tickets.index') }}" class="underline text-sm">Все заявки</a>
</div>

<div class="bg-white border rounded overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-left">
        <tr>
            <th class="p-2">ID</th>
            <th class="p-2">Компания</th>
            <th class="p-2">Владелец</th>
            <th class="p-2">Пользователей</th>
            <th class="p-2">Заявок</th>
            <th class="p-2">Статус</th>
            <th class="p-2">Действие</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($companies as $company)
            <tr class="border-t">
                <td class="p-2">{{ $company->id }}</td>
                <td class="p-2"><a href="{{ route('admin.companies.show', $company) }}" class="text-blue-600 underline">{{ $company->name }}</a></td>
                <td class="p-2">{{ $company->owner?->name ?? '—' }}</td>
                <td class="p-2">{{ $company->users_count }}</td>
                <td class="p-2">{{ $company->tickets_count }}</td>
                <td class="p-2">{{ $company->is_active ? 'активна' : 'неактивна' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('admin.companies.status', $company) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $company->is_active ? 0 : 1 }}">
                        <button type="submit" class="px-2 py-1 border rounded text-xs">
                            {{ $company->is_active ? 'Отключить' : 'Включить' }}
                        </button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $companies->links() }}</div>
@endsection
