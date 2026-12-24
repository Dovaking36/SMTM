@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-4">
    <h1 class="text-lg font-semibold">{{ $company->name }}</h1>
    <a href="{{ route('company.users.create') }}" class="px-3 py-2 bg-blue-600 text-white rounded">+ Добавить пользователя</a>
</div>

<div class="bg-white border rounded overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-left">
        <tr>
            <th class="p-2">Имя</th>
            <th class="p-2">Email</th>
            <th class="p-2">Роль</th>
            <th class="p-2">Статус</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($users as $member)
            <tr class="border-t">
                <td class="p-2">{{ $member->name }}</td>
                <td class="p-2">{{ $member->email }}</td>
                <td class="p-2">{{ $member->role?->name }}</td>
                <td class="p-2">{{ $member->is_active ? 'активен' : 'неактивен' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
