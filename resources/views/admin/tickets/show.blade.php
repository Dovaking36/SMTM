@extends('layouts.app')

@section('content')
<a href="{{ route('admin.tickets.index') }}" class="text-sm text-blue-600 underline">&larr; Ко всем заявкам</a>

<div class="bg-white border rounded p-4 mt-3">
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-lg font-semibold">{{ $ticket->ticket_number }} · {{ $ticket->title }}</h1>
        <div class="flex items-center gap-2">
            <span class="text-sm px-2 py-1 bg-blue-50 border border-blue-200 rounded">{{ $ticket->company?->name }}</span>
            <span class="text-sm px-2 py-1 bg-gray-100 rounded">{{ $ticket->status?->name }}</span>
        </div>
    </div>
    <dl class="grid grid-cols-2 gap-2 text-sm mt-3">
        <div><dt class="text-gray-500">Приоритет</dt><dd>{{ $ticket->priority?->name }}</dd></div>
        <div><dt class="text-gray-500">Заявитель</dt><dd>{{ $ticket->requester?->name }}</dd></div>
        <div><dt class="text-gray-500">Исполнитель</dt><dd>{{ $ticket->assignee?->name ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">Категория / отдел</dt><dd>{{ $ticket->category?->name ?? '—' }} / {{ $ticket->department?->name ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">SLA</dt><dd>{{ $ticket->slaPolicy?->name ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">Дедлайны (ответ / решение)</dt><dd>{{ $ticket->first_response_due_at?->format('d.m.Y H:i') ?? '—' }} / {{ $ticket->resolution_due_at?->format('d.m.Y H:i') ?? '—' }}</dd></div>
        <div><dt class="text-gray-500">Создана</dt><dd>{{ $ticket->created_at?->format('d.m.Y H:i') }}</dd></div>
        <div><dt class="text-gray-500">Ответ / решение / закрытие</dt>
            <dd>{{ $ticket->first_response_at?->format('d.m.Y H:i') ?? '—' }} /
                {{ $ticket->resolved_at?->format('d.m.Y H:i') ?? '—' }} /
                {{ $ticket->closed_at?->format('d.m.Y H:i') ?? '—' }}</dd></div>
    </dl>
    <p class="mt-4 whitespace-pre-line text-sm">{{ $ticket->description }}</p>
</div>

<div class="bg-white border rounded p-4 mt-4">
    <h2 class="font-semibold mb-3 text-sm">Комментарии ({{ $ticket->comments->count() }})</h2>
    @forelse ($ticket->comments as $comment)
        <div class="border-t py-2 text-sm">
            <div class="flex items-center gap-2">
                <strong>{{ $comment->user?->name }}</strong>
                <span class="text-gray-500">{{ $comment->created_at?->format('d.m.Y H:i') }}</span>
                @if ($comment->is_internal)
                    <span class="px-1.5 py-0.5 bg-yellow-100 text-yellow-800 rounded text-xs">внутренний</span>
                @endif
            </div>
            <p class="whitespace-pre-line mt-1">{{ $comment->body }}</p>
        </div>
    @empty
        <p class="text-gray-500 text-sm">Комментариев нет.</p>
    @endforelse
</div>

<div class="bg-white border rounded p-4 mt-4">
    <h2 class="font-semibold mb-2 text-sm">Вложения ({{ $ticket->attachments->count() }})</h2>
    <ul class="text-sm text-gray-600 space-y-1">
        @forelse ($ticket->attachments as $attachment)
            <li>{{ $attachment->file_name }} · {{ $attachment->user?->name }} · {{ $attachment->created_at?->format('d.m.Y H:i') }}</li>
        @empty
            <li>Вложений нет.</li>
        @endforelse
    </ul>
</div>

<div class="bg-white border rounded p-4 mt-4">
    <h2 class="font-semibold mb-2 text-sm">История изменений</h2>
    <ul class="text-sm text-gray-600 space-y-1">
        @forelse ($ticket->history as $entry)
            <li>{{ $entry->created_at?->format('d.m.Y H:i') }} · {{ $entry->user?->name }} · {{ $entry->field_name }}: {{ $entry->old_value ?? '—' }} &rarr; {{ $entry->new_value ?? '—' }}</li>
        @empty
            <li>Записей нет.</li>
        @endforelse
    </ul>
</div>
@endsection
