<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Asset;
use App\Models\Company;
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
use App\Services\AssetService;
use App\Services\KnowledgeBaseService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class ServiceLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_create_valid_models_for_every_entity(): void
    {
        $company = Company::factory()->create();
        $this->useCompany($company);

        $department = Department::factory()->create();
        $role = Role::factory()->create();
        $user = User::factory()->create(['role_id' => $role->id, 'department_id' => $department->id]);
        $status = TicketStatus::factory()->create();
        $priority = TicketPriority::factory()->create();
        $parentCategory = TicketCategory::factory()->create();
        $category = TicketCategory::factory()->childOf($parentCategory)->create();
        $sla = SlaPolicy::factory()->create();
        $asset = Asset::factory()->assignedTo($user)->inDepartment($department)->create();
        $ticket = Ticket::factory()
            ->forRequester($user)
            ->assignedTo($user)
            ->withStatus($status)
            ->create([
                'priority_id' => $priority->id,
                'department_id' => $department->id,
                'category_id' => $category->id,
                'asset_id' => $asset->id,
                'sla_policy_id' => $sla->id,
            ]);
        $comment = TicketComment::factory()->internal()->forTicket($ticket)->create(['user_id' => $user->id]);
        $attachment = TicketAttachment::factory()->forComment($comment)->create(['user_id' => $user->id]);
        $history = TicketHistory::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $user->id]);
        $article = KnowledgeBaseArticle::factory()->published()->create([
            'author_id' => $user->id,
            'category_id' => $category->id,
        ]);

        $this->assertSame($parentCategory->id, $category->parent_id);
        $this->assertTrue($ticket->requester->is($user));
        $this->assertTrue($ticket->assignee->is($user));
        $this->assertTrue($comment->attachments->first()->is($attachment));
        $this->assertSame($ticket->id, $history->ticket_id);
        $this->assertSame(ArticleStatus::Published->value, $article->status);
        $this->assertTrue($article->is_public);
    }

    public function test_user_service_creates_updates_and_toggles_users(): void
    {
        $this->seed();
        $this->useDefaultCompany();

        $service = app(UserService::class);
        $department = Department::factory()->create();

        $user = $service->create([
            'name' => 'Иван Петров',
            'email' => 'ivan@example.com',
            'password' => 'secret-password',
            'department_id' => $department->id,
        ]);

        $this->assertSame('user', $user->role->name);
        $this->assertTrue(Hash::check('secret-password', $user->password_hash));

        $user = $service->update($user, [
            'name' => 'Иван Сидоров',
            'password' => 'new-secret',
        ]);

        $this->assertSame('Иван Сидоров', $user->name);
        $this->assertTrue(Hash::check('new-secret', $user->password_hash));

        $user = $service->deactivate($user);
        $this->assertFalse($user->is_active);
        $this->assertSame(2, User::active()->count());

        $user = $service->activate($user);
        $this->assertTrue($user->is_active);
        $this->assertSame(3, User::active()->count());

        $user = $service->recordLogin($user);
        $this->assertNotNull($user->last_login_at);
    }

    public function test_asset_service_manages_assets(): void
    {
        $service = app(AssetService::class);
        $this->useCompany(Company::factory()->create());
        $department = Department::factory()->create();
        $user = User::factory()->create(['role_id' => Role::factory()->create()->id]);

        $asset = $service->create([
            'asset_tag' => 'AST-100',
            'type' => 'Laptop',
            'name' => 'Dell Latitude',
            'department_id' => $department->id,
            'status' => 'In stock',
        ]);

        $this->assertSame('AST-100', $asset->asset_tag);
        $this->assertNull($asset->user_id);

        $asset = $service->assignTo($asset, $user);
        $this->assertSame($user->id, $asset->user_id);

        $asset = $service->update($asset, ['status' => 'In use', 'model' => 'Latitude 5540']);
        $this->assertSame('In use', $asset->status);
        $this->assertSame('Latitude 5540', $asset->model);
        $this->assertSame($user->id, $asset->user_id);

        $asset = $service->assignTo($asset, null);
        $this->assertNull($asset->user_id);
    }

    public function test_knowledge_base_service_handles_draft_publish_and_archive(): void
    {
        $service = app(KnowledgeBaseService::class);
        $this->useCompany(Company::factory()->create());
        $author = User::factory()->create(['role_id' => Role::factory()->create()->id]);

        $article = $service->create([
            'author_id' => $author->id,
            'title' => 'Как перезагрузить Wi-Fi',
            'content' => 'Выключите и включите роутер.',
        ]);

        $this->assertSame(ArticleStatus::Draft->value, $article->status);
        $this->assertFalse($article->is_public);
        $this->assertSame(0, KnowledgeBaseArticle::visibleToPublic()->count());

        $article = $service->publish($article);
        $this->assertSame(ArticleStatus::Published->value, $article->status);
        $this->assertTrue($article->is_public);
        $this->assertSame(1, KnowledgeBaseArticle::visibleToPublic()->count());
        $this->assertSame(1, KnowledgeBaseArticle::published()->count());

        $article = $service->update($article, [
            'status' => ArticleStatus::Draft,
            'is_public' => false,
            'title' => 'Обновлённая инструкция',
        ]);
        $this->assertSame('Draft', $article->status);
        $this->assertSame('Обновлённая инструкция', $article->title);

        $article = $service->archive($article);
        $this->assertSame(ArticleStatus::Archived->value, $article->status);
        $this->assertFalse($article->is_public);

        $this->expectException(InvalidArgumentException::class);
        $service->update($article, ['status' => 'Unknown']);
    }

    public function test_query_scopes_filter_records(): void
    {
        $this->useCompany(Company::factory()->create());
        $role = Role::factory()->create();
        $requester = User::factory()->create(['role_id' => $role->id]);
        $assignee = User::factory()->create(['role_id' => $role->id]);
        User::factory()->inactive()->create(['role_id' => $role->id]);

        $openStatus = TicketStatus::factory()->create(['name' => 'Open', 'is_active' => true, 'sort_order' => 1]);
        $closedStatus = TicketStatus::factory()->closed()->create(['name' => 'Closed', 'sort_order' => 2]);
        TicketStatus::factory()->inactive()->create();

        $low = TicketPriority::factory()->create(['level' => 10]);
        TicketPriority::factory()->inactive()->create(['level' => 20]);

        $root = TicketCategory::factory()->create();
        TicketCategory::factory()->childOf($root)->create();

        $openTicket = Ticket::factory()
            ->withStatus($openStatus)
            ->assignedTo($assignee)
            ->forRequester($requester)
            ->create(['priority_id' => $low->id]);
        $closedTicket = Ticket::factory()
            ->withStatus($closedStatus)
            ->forRequester($requester)
            ->create(['priority_id' => $low->id]);

        TicketComment::factory()->internal()->forTicket($openTicket)->create(['user_id' => $assignee->id]);
        TicketComment::factory()->forTicket($openTicket)->create(['user_id' => $requester->id]);

        $this->assertSame(2, User::active()->count());
        $this->assertSame(2, TicketStatus::active()->count());
        $this->assertSame(['Open', 'Closed'], TicketStatus::active()->ordered()->pluck('name')->all());
        $this->assertSame(1, TicketPriority::active()->count());
        $this->assertSame(2, TicketCategory::active()->count());
        $this->assertSame(1, TicketCategory::active()->roots()->count());
        $this->assertSame(1, Ticket::open()->count());
        $this->assertTrue(Ticket::open()->first()->is($openTicket));
        $this->assertSame(1, Ticket::assignedTo($assignee)->count());
        $this->assertSame(2, Ticket::requestedBy($requester)->count());
        $this->assertTrue(Ticket::recent()->first()->is($closedTicket));
        $this->assertSame(1, TicketComment::visibleToRequester()->count());
        $this->assertSame(1, TicketComment::internal()->count());
    }
}
