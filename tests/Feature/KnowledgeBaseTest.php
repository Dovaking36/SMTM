<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Company;
use App\Models\KnowledgeBaseArticle;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeBaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->useDefaultCompany();
    }

    public function test_requester_sees_only_published_public_articles(): void
    {
        $agent = $this->agent();
        $published = KnowledgeBaseArticle::factory()->published()->create(['author_id' => $agent->id]);
        $draft = KnowledgeBaseArticle::factory()->create(['author_id' => $agent->id]);

        $this->actingAs($this->requester())
            ->get(route('kb.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($draft->title);

        $this->actingAs($this->requester())
            ->get(route('kb.show', $published))
            ->assertOk()
            ->assertSee($published->title);

        $this->actingAs($this->requester())
            ->get(route('kb.show', $draft))
            ->assertForbidden();
    }

    public function test_staff_can_create_and_publish_article(): void
    {
        $agent = $this->agent();
        $category = TicketCategory::where('name', 'Software')->firstOrFail();

        $this->actingAs($agent)
            ->post(route('kb.store'), [
                'title' => 'Как перезагрузить роутер',
                'content' => 'Выключите и включите питание.',
                'category_id' => $category->id,
                'is_public' => '1',
            ])
            ->assertRedirect();

        $article = KnowledgeBaseArticle::latest('id')->firstOrFail();

        $this->assertSame(ArticleStatus::Draft->value, $article->status);
        $this->assertSame($agent->id, $article->author_id);
        $this->assertTrue($article->is_public);
        $this->assertSame($category->id, $article->category_id);

        $this->actingAs($agent)
            ->patch(route('kb.publish', $article))
            ->assertRedirect(route('kb.manage'));

        $this->assertSame(ArticleStatus::Published->value, $article->refresh()->status);

        $this->actingAs($this->requester())
            ->get(route('kb.show', $article))
            ->assertOk();
    }

    public function test_staff_can_edit_article_and_unpublish(): void
    {
        $agent = $this->agent();
        $article = KnowledgeBaseArticle::factory()->published()->create(['author_id' => $agent->id]);

        $this->actingAs($agent)
            ->patch(route('kb.update', $article), [
                'title' => 'Новый заголовок',
                'content' => 'Новое содержание',
                'is_public' => '1',
            ])
            ->assertRedirect(route('kb.show', $article));

        $article->refresh();

        $this->assertSame('Новый заголовок', $article->title);
        $this->assertSame(ArticleStatus::Published->value, $article->status);

        $this->actingAs($agent)
            ->patch(route('kb.publish', $article))
            ->assertRedirect(route('kb.manage'));

        $this->assertSame(ArticleStatus::Draft->value, $article->refresh()->status);

        $this->actingAs($this->requester())
            ->get(route('kb.show', $article))
            ->assertForbidden();
    }

    public function test_requester_cannot_manage_articles(): void
    {
        $this->actingAs($this->requester())
            ->get(route('kb.manage'))
            ->assertForbidden();

        $this->actingAs($this->requester())
            ->get(route('kb.create'))
            ->assertForbidden();

        $this->actingAs($this->requester())
            ->post(route('kb.store'), [
                'title' => 'Статья',
                'content' => 'Содержание',
            ])
            ->assertForbidden();
    }

    public function test_articles_are_isolated_between_companies(): void
    {
        $agent = $this->agent();
        $ownArticle = KnowledgeBaseArticle::factory()->published()->create(['author_id' => $agent->id]);

        $otherCompany = Company::factory()->create(['name' => 'Beta']);
        $foreignArticle = app(CompanyContext::class)->run($otherCompany, fn (): KnowledgeBaseArticle => KnowledgeBaseArticle::factory()->published()->create());

        $this->actingAs($this->requester())
            ->get(route('kb.index'))
            ->assertOk()
            ->assertSee($ownArticle->title)
            ->assertDontSee($foreignArticle->title);

        $this->actingAs($this->requester())
            ->get(route('kb.show', $foreignArticle))
            ->assertNotFound();
    }

    private function requester(): User
    {
        return User::where('email', 'user@example.com')->firstOrFail();
    }

    private function agent(): User
    {
        return User::where('email', 'agent@example.com')->firstOrFail();
    }
}
