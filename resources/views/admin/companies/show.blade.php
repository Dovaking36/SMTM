@extends('layouts.app')

@section('content')
<a href="{{ route('admin.companies.index') }}" class="text-sm text-blue-600 underline">&larr; К компаниям</a>

<div class="flex items-center justify-between bg-white border rounded p-4 mt-3">
    <div>
        <h1 class="text-lg font-semibold">{{ $company->name }}</h1>
        <p class="text-sm text-gray-600 mt-1">
            Владелец: {{ $company->owner?->name ?? '—' }} ·
            Статус: {{ $company->is_active ? 'активна' : 'неактивна' }} ·
            Пользователей: {{ $users->count() }}
        </p>
    </div>
    <form method="POST" action="{{ route('admin.companies.status', $company) }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="is_active" value="{{ $company->is_active ? 0 : 1 }}">
        <button type="submit" class="px-3 py-1.5 border rounded text-sm">
            {{ $company->is_active ? 'Отключить компанию' : 'Включить компанию' }}
        </button>
    </form>
</div>

<h2 class="font-semibold mt-6 mb-2">Пользователи</h2>
<div class="bg-white border rounded overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-left">
        <tr>
            <th class="p-2">Имя</th>
            <th class="p-2">Email</th>
            <th class="p-2">Роль</th>
            <th class="p-2">Статус</th>
            <th class="p-2">Действие</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($users as $member)
            <tr class="border-t">
                <td class="p-2">{{ $member->name }}</td>
                <td class="p-2">{{ $member->email }}</td>
                <td class="p-2">{{ $member->is_platform_admin ? 'платформенный админ' : $member->role?->name }}</td>
                <td class="p-2">{{ $member->is_active ? 'активен' : 'неактивен' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('admin.users.status', $member) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $member->is_active ? 0 : 1 }}">
                        <button type="submit" class="px-2 py-1 border rounded text-xs">
                            {{ $member->is_active ? 'Отключить' : 'Включить' }}
                        </button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<h2 class="font-semibold mt-6 mb-2">Заявки</h2>
<div class="bg-white border rounded overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-left">
        <tr>
            <th class="p-2">Номер</th>
            <th class="p-2">Заголовок</th>
            <th class="p-2">Статус</th>
            <th class="p-2">Заявитель</th>
            <th class="p-2">Создана</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($tickets as $ticket)
            <tr class="border-t">
                <td class="p-2 font-mono"><a href="{{ route('admin.tickets.show', $ticket) }}" class="text-blue-600 underline">{{ $ticket->ticket_number }}</a></td>
                <td class="p-2">{{ $ticket->title }}</td>
                <td class="p-2">{{ $ticket->status?->name }}</td>
                <td class="p-2">{{ $ticket->requester?->name }}</td>
                <td class="p-2">{{ $ticket->created_at?->format('d.m.Y H:i') }}</td>
            </tr>
        @empty
            <tr class="border-t"><td colspan="5" class="p-2 text-gray-500">Заявок нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
