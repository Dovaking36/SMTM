<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Department;
use App\Models\KnowledgeBaseArticle;
use App\Models\Role;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\TicketPriority;
use App\Models\TicketStatus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ServiceDeskModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_dictionaries_are_seeded(): void
    {
        $this->seed();
        $this->useDefaultCompany();

        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('ticket_statuses', 7);
        $this->assertDatabaseCount('ticket_priorities', 4);
        $this->assertDatabaseCount('ticket_categories', 6);
    }

    public function test_entities_and_relationships_work_together(): void
    {
        $this->seed();
        $this->useDefaultCompany();

        $role = Role::where('name', 'user')->firstOrFail();
        $status = TicketStatus::where('name', 'New')->firstOrFail();
        $priority = TicketPriority::where('name', 'Normal')->firstOrFail();
        $category = TicketCategory::where('name', 'Laptop')->firstOrFail();

        $department = Department::create(['name' => 'IT']);
        $requester = User::factory()->create([
            'role_id' => $role->id,
            'department_id' => $department->id,
        ]);
        $assignee = User::factory()->create(['role_id' => $role->id]);

        $asset = Asset::create([
            'asset_tag' => 'AST-001',
            'type' => 'Laptop',
            'name' => 'Dell Latitude',
            'user_id' => $requester->id,
            'department_id' => $department->id,
            'status' => 'In use',
        ]);

        $sla = SlaPolicy::create([
            'name' => 'Standard',
            'response_time_minutes' => 60,
            'resolution_time_minutes' => 1440,
        ]);

        $ticket = Ticket::create([
            'ticket_number' => 'TKT-0001',
            'title' => 'Wi-Fi does not work',
            'description' => 'Cannot connect to corporate network.',
            'requester_id' => $requester->id,
            'assignee_id' => $assignee->id,
            'department_id' => $department->id,
            'category_id' => $category->id,
            'priority_id' => $priority->id,
            'status_id' => $status->id,
            'asset_id' => $asset->id,
            'sla_policy_id' => $sla->id,
        ]);

        $comment = TicketComment::create([
            'ticket_id' => $ticket->id,
            'user_id' => $assignee->id,
            'body' => 'Internal note',
            'is_internal' => true,
        ]);

        $attachment = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'comment_id' => $comment->id,
            'user_id' => $assignee->id,
            'file_name' => 'log.txt',
            'file_path' => 'tickets/1/log.txt',
            'mime_type' => 'text/plain',
            'file_size' => 1024,
        ]);

        TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $assignee->id,
            'field_name' => 'status_id',
            'old_value' => null,
            'new_value' => (string) $status->id,
        ]);

        $article = KnowledgeBaseArticle::create([
            'category_id' => $category->id,
            'author_id' => $requester->id,
            'title' => 'Wi-Fi troubleshooting',
            'content' => 'Reconnect to the network.',
            'status' => 'Published',
            'is_public' => true,
        ]);

        $this->assertTrue($ticket->requester->is($requester));
        $this->assertTrue($ticket->assignee->is($assignee));
        $this->assertTrue($ticket->asset->is($asset));
        $this->assertTrue($ticket->slaPolicy->is($sla));
        $this->assertTrue($ticket->status->is($status));
        $this->assertCount(1, $ticket->comments);
        $this->assertCount(1, $ticket->attachments);
        $this->assertCount(1, $ticket->history);
        $this->assertTrue($comment->attachments->first()->is($attachment));
        $this->assertTrue($article->author->is($requester));
        $this->assertTrue($category->parent->is(TicketCategory::where('name', 'Hardware')->firstOrFail()));
        $this->assertTrue($requester->requestedTickets->contains($ticket));
        $this->assertTrue($assignee->assignedTickets->contains($ticket));
        $this->assertTrue($department->assets->contains($asset));
        $this->assertTrue(Hash::check('password', $requester->password_hash));
        $this->assertTrue(Auth::attempt(['email' => $requester->email, 'password' => 'password']));
    }

    public function test_referenced_records_cannot_be_deleted(): void
    {
        $this->seed();
        $this->useDefaultCompany();

        $role = Role::where('name', 'user')->firstOrFail();
        User::factory()->create(['role_id' => $role->id]);

        $this->expectException(QueryException::class);

        $role->delete();
    }

    public function test_unique_constraints_are_enforced(): void
    {
        $this->seed();
        $this->useDefaultCompany();

        $role = Role::where('name', 'user')->firstOrFail();
        User::factory()->create(['role_id' => $role->id]);

        $this->expectException(QueryException::class);

        Role::create(['name' => 'admin']);
    }
}
