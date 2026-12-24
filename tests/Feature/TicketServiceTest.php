<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TicketServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->useDefaultCompany();
    }

    public function test_tickets_are_created_with_sequential_numbers_and_initial_history(): void
    {
        $service = app(TicketService::class);
        $requester = $this->requester();
        $priority = TicketPriority::where('name', 'Normal')->firstOrFail();

        $first = $service->create([
            'title' => 'Первый тикет',
            'description' => 'Описание первого тикета',
            'requester_id' => $requester->id,
            'priority_id' => $priority->id,
        ]);

        $second = $service->create([
            'title' => 'Второй тикет',
            'description' => 'Описание второго тикета',
            'requester_id' => $requester->id,
            'priority_id' => $priority->id,
        ]);

        $this->assertSame('TKT-000001', $first->ticket_number);
        $this->assertSame('TKT-000002', $second->ticket_number);
        $this->assertSame('New', $first->status->name);
        $this->assertNull($first->first_response_at);
        $this->assertNull($first->resolved_at);
        $this->assertNull($first->closed_at);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $first->id,
            'user_id' => $requester->id,
            'field_name' => 'status_id',
            'old_value' => null,
            'new_value' => 'New',
        ]);
    }

    public function test_status_changes_update_lifecycle_timestamps_and_history(): void
    {
        $service = app(TicketService::class);
        $agent = $this->agent();
        $ticket = $this->createTicket();

        $inProgress = TicketStatus::where('name', 'In Progress')->firstOrFail();
        $resolved = TicketStatus::where('name', 'Resolved')->firstOrFail();
        $closed = TicketStatus::where('name', 'Closed')->firstOrFail();
        $reopened = TicketStatus::where('name', 'Open')->firstOrFail();

        $ticket = $service->updateStatus($ticket, $inProgress, $agent);
        $this->assertNotNull($ticket->first_response_at);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);

        $ticket = $service->updateStatus($ticket, $resolved, $agent);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);

        $ticket = $service->updateStatus($ticket, $closed, $agent);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertNotNull($ticket->closed_at);

        $firstResponseAt = $ticket->first_response_at;

        $ticket = $service->updateStatus($ticket, $reopened, $agent);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);
        $this->assertTrue($firstResponseAt->equalTo($ticket->first_response_at));

        $this->assertSame(5, $ticket->history()->count());
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'field_name' => 'status_id',
            'old_value' => 'New',
            'new_value' => 'In Progress',
        ]);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'status_id',
            'old_value' => 'Closed',
            'new_value' => 'Open',
        ]);
    }

    public function test_setting_the_same_status_is_a_noop(): void
    {
        $service = app(TicketService::class);
        $agent = $this->agent();
        $ticket = $this->createTicket();
        $newStatus = TicketStatus::where('name', 'New')->firstOrFail();

        $ticket = $service->updateStatus($ticket, $newStatus, $agent);

        $this->assertNull($ticket->first_response_at);
        $this->assertSame(1, $ticket->history()->count());
    }

    public function test_assigning_and_updating_details_are_recorded_in_history(): void
    {
        $service = app(TicketService::class);
        $agent = $this->agent();
        $ticket = $this->createTicket();
        $high = TicketPriority::where('name', 'High')->firstOrFail();
        $category = TicketCategory::where('name', 'Laptop')->firstOrFail();

        $ticket = $service->assign($ticket, $agent, $agent);
        $this->assertSame($agent->id, $ticket->assignee_id);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'field_name' => 'assignee_id',
            'old_value' => null,
            'new_value' => $agent->name,
        ]);

        $ticket = $service->updateDetails($ticket, [
            'title' => 'Обновлённый заголовок',
            'priority_id' => $high->id,
            'category_id' => $category->id,
            'status_id' => TicketStatus::where('name', 'Closed')->value('id'),
        ], $agent);

        $this->assertSame('Обновлённый заголовок', $ticket->title);
        $this->assertSame($high->id, $ticket->priority_id);
        $this->assertSame($category->id, $ticket->category_id);
        $this->assertSame('New', $ticket->status->name);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'priority_id',
            'old_value' => 'Normal',
            'new_value' => 'High',
        ]);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'category_id',
            'old_value' => null,
            'new_value' => 'Laptop',
        ]);
        $this->assertDatabaseHas('ticket_history', [
            'ticket_id' => $ticket->id,
            'field_name' => 'title',
            'old_value' => 'Тестовый тикет',
            'new_value' => 'Обновлённый заголовок',
        ]);

        $historyCount = $ticket->history()->count();
        $service->updateDetails($ticket, ['title' => 'Обновлённый заголовок'], $agent);
        $this->assertSame($historyCount, $ticket->history()->count());
    }

    public function test_comments_update_first_response_only_for_public_agent_replies(): void
    {
        $service = app(TicketService::class);
        $requester = $this->requester();
        $agent = $this->agent();
        $ticket = $this->createTicket();

        $internal = $service->addComment($ticket, $agent, 'Внутренняя заметка', true);
        $this->assertTrue($internal->is_internal);
        $this->assertNull($ticket->refresh()->first_response_at);

        $service->addComment($ticket, $requester, 'Спасибо, жду ответа');
        $this->assertNull($ticket->refresh()->first_response_at);

        $service->addComment($ticket, $agent, 'Публичный ответ');
        $firstResponseAt = $ticket->refresh()->first_response_at;
        $this->assertNotNull($firstResponseAt);

        $service->addComment($ticket, $agent, 'Ещё один ответ');
        $this->assertTrue($firstResponseAt->equalTo($ticket->refresh()->first_response_at));
    }

    public function test_attachment_can_target_a_ticket_or_a_comment_of_the_same_ticket(): void
    {
        $service = app(TicketService::class);
        $agent = $this->agent();
        $ticket = $this->createTicket();
        $comment = $service->addComment($ticket, $agent, 'Комментарий');
        $otherTicket = $this->createTicket();

        $attachment = $service->addAttachment($ticket, $agent, [
            'file_name' => 'log.txt',
            'file_path' => 'tickets/log.txt',
            'mime_type' => 'text/plain',
            'file_size' => 1024,
        ], $comment);

        $this->assertSame($ticket->id, $attachment->ticket_id);
        $this->assertSame($comment->id, $attachment->comment_id);

        $this->expectException(InvalidArgumentException::class);

        $service->addAttachment($otherTicket, $agent, [
            'file_name' => 'log.txt',
            'file_path' => 'tickets/log.txt',
            'mime_type' => 'text/plain',
            'file_size' => 1024,
        ], $comment);
    }

    private function requester(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }

    private function agent(): User
    {
        return User::where('email', 'agent@example.com')->firstOrFail();
    }

    private function createTicket(): Ticket
    {
        return app(TicketService::class)->create([
            'title' => 'Тестовый тикет',
            'description' => 'Описание тестового тикета',
            'requester_id' => $this->requester()->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
        ]);
    }
}
