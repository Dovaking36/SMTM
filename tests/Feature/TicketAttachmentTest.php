<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketPriority;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed();
        $this->useDefaultCompany();
    }

    public function test_staff_can_attach_files_to_ticket(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());

        $this->actingAs($agent)
            ->post(route('tickets.attachments.store', $ticket), [
                'attachments' => [
                    UploadedFile::fake()->create('log.txt', 100, 'text/plain'),
                    UploadedFile::fake()->create('screen.png', 200, 'image/png'),
                ],
            ])
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('status');

        $this->assertSame(2, $ticket->attachments()->count());
        $this->assertSame('log.txt', $ticket->attachments()->first()->file_name);

        Storage::disk('public')->assertExists($ticket->attachments()->first()->file_path);
    }

    public function test_requester_can_attach_to_own_ticket_but_not_to_foreign(): void
    {
        $requester = $this->requester();
        $ownTicket = $this->createTicket($requester);
        $foreignTicket = $this->createTicket($this->agent());

        $this->actingAs($requester)
            ->post(route('tickets.attachments.store', $ownTicket), [
                'attachments' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
            ])
            ->assertRedirect(route('tickets.show', $ownTicket));

        $this->assertSame(1, $ownTicket->attachments()->count());

        $this->actingAs($requester)
            ->post(route('tickets.attachments.store', $foreignTicket), [
                'attachments' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
            ])
            ->assertForbidden();

        $this->assertSame(0, $foreignTicket->attachments()->count());
    }

    public function test_attachment_can_be_downloaded(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());

        $this->actingAs($agent)
            ->post(route('tickets.attachments.store', $ticket), [
                'attachments' => [UploadedFile::fake()->create('log.txt', 100, 'text/plain')],
            ]);

        $attachment = $ticket->attachments()->firstOrFail();

        $this->actingAs($agent)
            ->get(route('attachments.show', $attachment))
            ->assertOk()
            ->assertDownload('log.txt');
    }

    public function test_requester_cannot_download_attachment_of_internal_comment(): void
    {
        $agent = $this->agent();
        $requester = $this->requester();
        $ticket = $this->createTicket($requester);

        $service = app(TicketService::class);
        $comment = $service->addComment($ticket, $agent, 'Секретная заметка', true);
        $attachment = $service->addAttachment($ticket, $agent, [
            'file_name' => 'internal.txt',
            'file_path' => 'tickets/internal.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
        ], $comment);

        Storage::disk('public')->put('tickets/internal.txt', 'secret');

        $this->actingAs($requester)
            ->get(route('attachments.show', $attachment))
            ->assertForbidden();

        $this->actingAs($agent)
            ->get(route('attachments.show', $attachment))
            ->assertOk()
            ->assertDownload('internal.txt');
    }

    public function test_forbidden_file_type_is_rejected(): void
    {
        $agent = $this->agent();
        $ticket = $this->createTicket($this->requester());

        $this->actingAs($agent)
            ->post(route('tickets.attachments.store', $ticket), [
                'attachments' => [UploadedFile::fake()->create('malware.exe', 100)],
            ])
            ->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, $ticket->attachments()->count());
    }

    public function test_files_can_be_attached_at_ticket_creation(): void
    {
        $agent = $this->agent();

        $this->actingAs($agent)
            ->post(route('tickets.store'), [
                'title' => 'Заявка с вложением',
                'description' => 'Описание',
                'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
                'attachments' => [
                    UploadedFile::fake()->create('photo.png', 100, 'image/png'),
                    UploadedFile::fake()->create('log.txt', 100, 'text/plain'),
                ],
            ])
            ->assertRedirect();

        $ticket = Ticket::latest('id')->firstOrFail();

        $this->assertSame(2, $ticket->attachments()->count());
        $this->assertSame('photo.png', $ticket->attachments()->first()->file_name);
        Storage::disk('public')->assertExists($ticket->attachments()->first()->file_path);
    }

    private function requester(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }

    private function agent(): User
    {
        return User::where('email', 'agent@example.com')->firstOrFail();
    }

    private function createTicket(User $requester): Ticket
    {
        return app(TicketService::class)->create([
            'title' => 'Тестовый тикет',
            'description' => 'Описание тестового тикета',
            'requester_id' => $requester->id,
            'priority_id' => TicketPriority::where('name', 'Normal')->value('id'),
        ], $requester);
    }
}
