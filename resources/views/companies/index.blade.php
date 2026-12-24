@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-4">
    <h1 class="text-lg font-semibold">Компании</h1>
    <a href="{{ route('companies.create') }}" class="px-3 py-2 bg-blue-600 text-white rounded text-sm">+ Новая компания</a>
</div>

<table class="w-full bg-white border rounded text-sm">
    <thead>
        <tr class="text-left border-b">
            <th class="p-3">Название</th>
            <th class="p-3">Статус</th>
            <th class="p-3">Пользователи</th>
            <th class="p-3">Заявки</th>
            <th class="p-3"></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($companies as $company)
            <tr class="border-b">
                <td class="p-3">{{ $company->name }}</td>
                <td class="p-3">
                    <span class="px-2 py-0.5 rounded text-xs {{ $company->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">
                        {{ $company->is_active ? 'Активна' : 'Неактивна' }}
                    </span>
                </td>
                <td class="p-3">{{ $company->users_count }}</td>
                <td class="p-3">{{ $company->tickets_count }}</td>
                <td class="p-3">
                    <a href="{{ route('companies.edit', $company) }}" class="text-blue-600 underline">Изменить</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="p-3 text-gray-500">Компаний нет.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
