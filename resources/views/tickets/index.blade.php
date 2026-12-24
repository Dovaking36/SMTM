@extends('layouts.app')

@section('content')
<h1 class="text-lg font-semibold mb-4">Заявки</h1>

@if ($tickets->isEmpty())
    <p class="text-gray-600">Заявок пока нет. <a href="{{ route('tickets.create') }}" class="text-blue-600 underline">Создать первую</a>.</p>
@else
    <div class="bg-white border rounded overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 text-left">
            <tr>
                <th class="p-2">Номер</th>
                <th class="p-2">Заголовок</th>
                <th class="p-2">Статус</th>
                <th class="p-2">Приоритет</th>
                <th class="p-2">Заявитель</th>
                <th class="p-2">Исполнитель</th>
                <th class="p-2">Создана</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($tickets as $ticket)
                <tr class="border-t">
                    <td class="p-2 font-mono">
                        <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600 underline">{{ $ticket->ticket_number }}</a>
                    </td>
                    <td class="p-2">{{ $ticket->title }}</td>
                    <td class="p-2">{{ $ticket->status?->name }}</td>
                    <td class="p-2">{{ $ticket->priority?->name }}</td>
                    <td class="p-2">{{ $ticket->requester?->name }}</td>
                    <td class="p-2">{{ $ticket->assignee?->name ?? '—' }}</td>
                    <td class="p-2">{{ $ticket->created_at?->format('d.m.Y H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $tickets->links() }}</div>
@endif
@endsection
