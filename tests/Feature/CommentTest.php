<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::create(['name' => 'Entwurf', 'slug' => 'comsite01', 'comments_enabled' => true]);
        $this->site->writeFiles(['index.html' => '<h1>Hi</h1>']);
    }

    protected function tearDown(): void
    {
        foreach (Site::all() as $site) {
            File::deleteDirectory($site->dir());
        }
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create();
    }

    private function postComment(array $data, string $slug = 'comsite01')
    {
        return $this->postJson("/view/{$slug}/comments", $data);
    }

    private function thread(string $author, string $body = 'Text', ?Site $site = null): Comment
    {
        return ($site ?? $this->site)->comments()->create(['author' => $author, 'author_name' => $author === 'guest' ? 'Kunde' : null, 'body' => $body]);
    }

    public function test_guest_comments_with_name(): void
    {
        $this->postComment(['body' => "Logo größer\nbitte", 'author_name' => 'Anna'])->assertNoContent();

        $comment = Comment::sole();
        $this->assertSame('guest', $comment->author);
        $this->assertSame('Anna', $comment->author_name);
        $this->assertSame("Logo größer\nbitte", $comment->body);
    }

    public function test_guest_needs_a_name_and_text(): void
    {
        $this->postComment(['body' => 'x'])->assertJsonValidationErrors('author_name');
        $this->postComment(['author_name' => 'Anna'])->assertJsonValidationErrors('body');
        $this->postComment(['body' => str_repeat('x', 5001), 'author_name' => 'Anna'])->assertJsonValidationErrors('body');
        $this->postComment(['body' => 'x', 'author_name' => str_repeat('x', 81)])->assertJsonValidationErrors('author_name');
        $this->assertSame(0, Comment::count());
    }

    public function test_guest_without_comments_enabled_gets_403_and_no_comments(): void
    {
        $this->site->update(['comments_enabled' => false]);
        $this->thread('guest');

        $this->postComment(['body' => 'x', 'author_name' => 'Anna'])->assertForbidden();
        $this->get('/view/comsite01')->assertInertia(fn (Assert $page) => $page->where('comments', null));
        $this->assertSame(1, Comment::count());
    }

    public function test_admin_comments_without_comments_enabled_and_cannot_pose_as_guest(): void
    {
        $this->site->update(['comments_enabled' => false]);

        $this->actingAs($this->admin())->postComment(['body' => 'intern', 'author_name' => 'Fake', 'author' => 'guest'])->assertNoContent();

        $comment = Comment::sole();
        $this->assertSame('admin', $comment->author);
        $this->assertNull($comment->author_name);
    }

    public function test_guest_cannot_pose_as_admin(): void
    {
        $this->postComment(['body' => 'x', 'author_name' => 'Anna', 'author' => 'admin'])->assertNoContent();

        $this->assertSame('guest', Comment::sole()->author);
    }

    public function test_guest_does_not_see_internal_comments(): void
    {
        $internal = $this->thread('admin', 'geheim intern');
        $this->thread('agent', 'agent intern');
        $client = $this->thread('guest', 'vom Kunden');
        $client->site->comments()->create(['parent_id' => $client->id, 'author' => 'agent', 'author_name' => 'Claude Token', 'body' => 'Antwort vom Agenten']);

        $response = $this->get('/view/comsite01');
        $response->assertInertia(fn (Assert $page) => $page
            ->has('comments', 1)
            ->where('comments.0.id', $client->id)
            ->where('comments.0.author', 'guest')
            ->where('comments.0.replies.0.author', 'team')
            ->where('comments.0.replies.0.author_name', null)
            ->where('comments.0.replies.0.body', 'Antwort vom Agenten'));
        $this->assertStringNotContainsString('geheim intern', $response->getContent());
        $this->assertStringNotContainsString('Claude Token', $response->getContent());

        $this->actingAs($this->admin())->get('/view/comsite01')->assertInertia(fn (Assert $page) => $page
            ->has('comments', 3)
            ->where('comments.2.id', $internal->id));
    }

    public function test_guest_cannot_reply_to_internal_comment(): void
    {
        $internal = $this->thread('admin');

        $this->postComment(['body' => 'x', 'author_name' => 'Anna', 'parent_id' => $internal->id])->assertJsonValidationErrors('parent_id');
        $this->assertSame(1, Comment::count());
    }

    public function test_parent_of_another_site_is_rejected(): void
    {
        $other = Site::create(['name' => 'Andere', 'slug' => 'comsite02', 'comments_enabled' => true]);
        $foreign = $this->thread('guest', site: $other);

        $this->postComment(['body' => 'x', 'author_name' => 'Anna', 'parent_id' => $foreign->id])->assertJsonValidationErrors('parent_id');
        $this->actingAs($this->admin())->postComment(['body' => 'x', 'parent_id' => $foreign->id])->assertJsonValidationErrors('parent_id');
    }

    public function test_reply_to_a_reply_is_rejected(): void
    {
        $thread = $this->thread('guest');
        $reply = $this->site->comments()->create(['parent_id' => $thread->id, 'author' => 'guest', 'author_name' => 'Anna', 'body' => 'r']);

        $this->postComment(['body' => 'x', 'author_name' => 'Anna', 'parent_id' => $reply->id])->assertJsonValidationErrors('parent_id');
    }

    public function test_reply_reopens_a_resolved_comment(): void
    {
        $thread = $this->thread('guest');
        $thread->update(['resolved_at' => now()]);

        $this->postComment(['body' => 'doch nicht', 'author_name' => 'Anna', 'parent_id' => $thread->id])->assertNoContent();

        $this->assertNull($thread->fresh()->resolved_at);
        $this->assertSame($thread->id, Comment::latest('id')->first()->parent_id);
    }

    public function test_password_protected_site_needs_unlocking(): void
    {
        $this->site->update(['password' => Hash::make('geheim')]);

        $this->postComment(['body' => 'x', 'author_name' => 'Anna'])->assertForbidden();

        $this->post('/s/comsite01', ['password' => 'geheim']);
        $this->postComment(['body' => 'x', 'author_name' => 'Anna'])->assertNoContent();
    }

    public function test_guest_cannot_resolve_or_delete(): void
    {
        $thread = $this->thread('guest');

        $this->patch("/en/comments/{$thread->id}", ['resolved' => true])->assertRedirect('/en/login');
        $this->delete("/en/comments/{$thread->id}")->assertRedirect('/en/login');
        $this->assertNull($thread->fresh()->resolved_at);
    }

    public function test_admin_resolves_reopens_and_deletes(): void
    {
        $thread = $this->thread('guest');
        $reply = $this->site->comments()->create(['parent_id' => $thread->id, 'author' => 'admin', 'body' => 'r']);
        $this->actingAs($this->admin());

        $this->patch("/en/comments/{$thread->id}", ['resolved' => true])->assertRedirect();
        $this->assertNotNull($thread->fresh()->resolved_at);
        $this->patch("/en/comments/{$thread->id}", ['resolved' => false]);
        $this->assertNull($thread->fresh()->resolved_at);
        $this->patch("/en/comments/{$reply->id}", ['resolved' => true])->assertNotFound();

        $this->delete("/en/comments/{$reply->id}")->assertRedirect();
        $this->assertNotNull($thread->fresh());
        $this->site->comments()->create(['parent_id' => $thread->id, 'author' => 'admin', 'body' => 'r2']);
        $this->delete("/en/comments/{$thread->id}");
        $this->assertSame(0, Comment::count());
    }

    public function test_deleting_the_site_deletes_its_comments(): void
    {
        $thread = $this->thread('guest');
        $this->site->comments()->create(['parent_id' => $thread->id, 'author' => 'admin', 'body' => 'r']);

        $this->site->delete();

        $this->assertSame(0, Comment::count());
    }

    public function test_comment_does_not_change_updated_at_of_site_and_project(): void
    {
        $project = Project::create(['name' => 'P', 'slug' => 'comproj01']);
        $this->site->update(['project_id' => $project->id]);
        $this->travel(-1)->days();
        $this->site->touch();
        $this->travelBack();
        $siteAt = $this->site->fresh()->updated_at;
        $projectAt = $project->fresh()->updated_at;

        $this->postComment(['body' => 'x', 'author_name' => 'Anna'])->assertNoContent();
        $this->actingAs($this->admin())->patch('/en/comments/'.Comment::sole()->id, ['resolved' => true]);

        $this->assertEquals($siteAt, $this->site->fresh()->updated_at);
        $this->assertEquals($projectAt, $project->fresh()->updated_at);
    }

    public function test_admin_sees_open_comment_count_and_toggles_comments(): void
    {
        $this->thread('guest');
        $this->thread('admin')->update(['resolved_at' => now()]);
        $this->site->comments()->create(['parent_id' => Comment::first()->id, 'author' => 'admin', 'body' => 'r']);
        $this->actingAs($this->admin());

        $this->get('/en/sites')->assertInertia(fn (Assert $page) => $page->where('sites.0.open_comment_count', 1)->where('sites.0.comments_enabled', true));
        $this->get("/en/sites/{$this->site->id}")->assertInertia(fn (Assert $page) => $page->where('site.open_comment_count', 1));

        $this->patch("/en/sites/{$this->site->id}", ['comments_enabled' => false]);
        $this->assertFalse($this->site->fresh()->comments_enabled);
    }

    public function test_open_comment_count_never_reaches_the_client_page(): void
    {
        $project = Project::create(['name' => 'P', 'slug' => 'comproj02']);
        $this->site->update(['project_id' => $project->id]);
        $this->thread('guest');

        $this->get('/project/comproj02')->assertInertia(fn (Assert $page) => $page->missing('sites.0.open_comment_count'));
    }

    private function anchor(array $over = []): array
    {
        return [...['selector' => 'main > p:nth-of-type(2)', 'html' => '<p class="lead">', 'text' => 'Hallo Welt', 'x' => 0.25, 'y' => 1, 'viewport' => 1280], ...$over];
    }

    public function test_anchor_and_page_are_validated_and_stored(): void
    {
        $this->postComment(['body' => 'Hier', 'author_name' => 'Anna', 'page' => './about.html?x=1', 'anchor' => [...$this->anchor(), 'evil' => '<script>', 'color' => 'red']])->assertNoContent();

        $comment = Comment::sole();
        $this->assertSame('./about.html?x=1', $comment->page);
        $this->assertSame($this->anchor(), $comment->anchor);
        $this->get('/view/comsite01')->assertInertia(fn (Assert $page) => $page
            ->where('comments.0.page', './about.html?x=1')
            ->where('comments.0.anchor.selector', 'main > p:nth-of-type(2)')
            ->missing('comments.0.anchor.evil'));
    }

    public function test_empty_anchor_text_is_kept_as_empty_string(): void
    {
        $this->postComment(['body' => 'Bild', 'author_name' => 'Anna', 'page' => './', 'anchor' => $this->anchor(['text' => '', 'html' => '<img src="a.png">'])])->assertNoContent();

        $this->assertSame('', Comment::sole()->anchor['text']);
    }

    public function test_start_page_keeps_dot_slash_on_general_comments(): void
    {
        $this->postComment(['body' => 'Allgemein', 'author_name' => 'Anna', 'page' => './'])->assertNoContent();

        $this->assertSame('./', Comment::sole()->page);
        $this->assertNull(Comment::sole()->anchor);
    }

    public function test_too_long_or_invalid_anchor_values_are_rejected(): void
    {
        $base = ['body' => 'x', 'author_name' => 'Anna', 'page' => './'];
        foreach ([
            'anchor.selector' => ['selector' => str_repeat('a', 1001)],
            'anchor.html' => ['html' => '<p '.str_repeat('a', 300).'>'],
            'anchor.text' => ['text' => str_repeat('ä', 121)],
            'anchor.x' => ['x' => 1.5],
            'anchor.y' => ['y' => -0.1],
            'anchor.viewport' => ['viewport' => 'wide'],
        ] as $key => $over) {
            $this->postComment([...$base, 'anchor' => $this->anchor($over)])->assertJsonValidationErrors($key);
        }
        $this->postComment([...$base, 'anchor' => ['x' => 0.5]])->assertJsonValidationErrors(['anchor.selector', 'anchor.html']);
        $this->postComment([...$base, 'anchor' => 'body'])->assertJsonValidationErrors('anchor');
        $this->postComment([...$base, 'page' => str_repeat('a', 1025)])->assertJsonValidationErrors('page');

        $this->assertSame(0, Comment::count());
    }

    public function test_replies_have_no_anchor_or_page(): void
    {
        $thread = $this->thread('guest');
        $this->postComment(['body' => 'Antwort', 'author_name' => 'Anna', 'parent_id' => $thread->id, 'page' => './', 'anchor' => $this->anchor()])->assertNoContent();

        $reply = $thread->replies()->sole();
        $this->assertNull($reply->anchor);
        $this->assertNull($reply->page);
    }
}
