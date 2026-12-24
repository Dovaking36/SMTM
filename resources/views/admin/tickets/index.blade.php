@extends('layouts.app')

@section('title', 'Все заявки · SMTM')

@section('content')
@include('admin.partials.nav')

<h1 class="text-lg font-semibold mb-4">Все заявки</h1>

<form method="GET" action="{{ route('admin.tickets.index') }}" class="bg-white border rounded p-4 mb-4 flex flex-wrap items-end gap-3 text-sm">
    <div>
        <label class="block text-gray-500 mb-1">Компания</label>
        <select name="company_id" class="border rounded px-2 py-1">
            <option value="">Все компании</option>
            @foreach ($companies as $company)
                <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-gray-500 mb-1">Статус</label>
        <select name="status_id" class="border rounded px-2 py-1" @disabled($companyId === null)>
            <option value="">Все статусы</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected(request('status_id') == $status->id)>{{ $status->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-gray-500 mb-1">Приоритет</label>
        <select name="priority_id" class="border rounded px-2 py-1" @disabled($companyId === null)>
            <option value="">Все приоритеты</option>
            @foreach ($priorities as $priority)
                <option value="{{ $priority->id }}" @selected(request('priority_id') == $priority->id)>{{ $priority->name }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-3 py-1.5 bg-blue-600 text-white rounded">Показать</button>
    <a href="{{ route('admin.tickets.index') }}" class="text-blue-600 underline">Сбросить</a>
</form>

<table class="w-full bg-white border rounded text-sm">
    <thead>
        <tr class="text-left border-b">
            <th class="p-3">Номер</th>
            <th class="p-3">Заголовок</th>
            <th class="p-3">Компания</th>
            <th class="p-3">Заявитель</th>
            <th class="p-3">Исполнитель</th>
            <th class="p-3">Статус</th>
            <th class="p-3">Приоритет</th>
            <th class="p-3">Создана</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($tickets as $ticket)
            <tr class="border-b">
                <td class="p-3"><a href="{{ route('admin.tickets.show', $ticket) }}" class="text-blue-600 underline">{{ $ticket->ticket_number }}</a></td>
                <td class="p-3">{{ $ticket->title }}</td>
                <td class="p-3">{{ $ticket->company?->name }}</td>
                <td class="p-3">{{ $ticket->requester?->name }}</td>
                <td class="p-3">{{ $ticket->assignee?->name ?? '—' }}</td>
                <td class="p-3">{{ $ticket->status?->name }}</td>
                <td class="p-3">{{ $ticket->priority?->name }}</td>
                <td class="p-3">{{ $ticket->created_at?->format('d.m.Y H:i') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="p-3 text-gray-500">Заявок нет.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="mt-4">
    {{ $tickets->links() }}
</div>
@endsection
