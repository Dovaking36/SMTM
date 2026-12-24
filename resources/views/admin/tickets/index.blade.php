@extends('layouts.app')

@section('content')
<h1 class="text-lg font-semibold mb-4">Все заявки</h1>

<div class="bg-white border rounded overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-left">
        <tr>
            <th class="p-2">Номер</th>
            <th class="p-2">Компания</th>
            <th class="p-2">Заголовок</th>
            <th class="p-2">Статус</th>
            <th class="p-2">Приоритет</th>
            <th class="p-2">Заявитель</th>
            <th class="p-2">Создана</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($tickets as $ticket)
            <tr class="border-t">
                <td class="p-2 font-mono"><a href="{{ route('admin.tickets.show', $ticket) }}" class="text-blue-600 underline">{{ $ticket->ticket_number }}</a></td>
                <td class="p-2"><a href="{{ route('admin.companies.show', $ticket->company) }}" class="underline">{{ $ticket->company?->name }}</a></td>
                <td class="p-2">{{ $ticket->title }}</td>
                <td class="p-2">{{ $ticket->status?->name }}</td>
                <td class="p-2">{{ $ticket->priority?->name }}</td>
                <td class="p-2">{{ $ticket->requester?->name }}</td>
                <td class="p-2">{{ $ticket->created_at?->format('d.m.Y H:i') }}</td>
            </tr>
        @empty
            <tr class="border-t"><td colspan="7" class="p-2 text-gray-500">Заявок нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
