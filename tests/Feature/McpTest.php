<?php

namespace Tests\Feature;

use App\Mcp\Servers\PrevjuServer;
use App\Mcp\Tools;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Instructions;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::create(['name' => 'Kampagne Herbst', 'slug' => 'abc123', 'password' => Hash::make('geheim')]);
        $this->site->writeFiles(['index.html' => '<h1>v1</h1>', 'css/style.css' => 'h1{}']);
    }

    protected function tearDown(): void
    {
        foreach (Site::all() as $site) {
            File::deleteDirectory($site->dir());
        }
        parent::tearDown();
    }

    private function files(): array
    {
        return $this->site->fileList()->all();
    }

    // --- endpoint & auth ---

    public function test_endpoint_rejects_missing_and_revoked_tokens(): void
    {
        $call = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

        $this->postJson('/mcp', $call)->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('test');
        $this->postJson('/mcp', $call, ['Authorization' => "Bearer {$token->plainTextToken}"])
            ->assertOk()
            ->assertJsonPath('result.tools.0.name', 'get-compatibility')
            ->assertJsonCount(15, 'result.tools');

        $token->accessToken->delete();
        auth()->forgetGuards();
        $this->postJson('/mcp', $call, ['Authorization' => "Bearer {$token->plainTextToken}"])->assertUnauthorized();
    }

    // --- compatibility ---

    public function test_get_compatibility_returns_the_readme_section(): void
    {
        PrevjuServer::tool(Tools\GetCompatibility::class)
            ->assertOk()
            ->assertSee([
                'Check the draft against this before uploading',
                url('/s').'/<slug>/',
                '# What works',
                '| Root-absolute paths',
                "export default { base: './' }",
                'BrowserRouter basename',
            ])
            ->assertDontSee('# Setup');
    }

    public function test_docs_page_the_tool_reads_still_has_the_table(): void
    {
        $section = Tools\GetCompatibility::section();

        $this->assertStringStartsWith('# What works', $section);
        $this->assertStringContainsString('| Draft | Works? | Notes |', $section);
    }

    public function test_upload_tools_and_instructions_point_to_get_compatibility(): void
    {
        foreach ([Tools\CreateSite::class, Tools\WriteFiles::class, Tools\GetUploadUrl::class] as $tool) {
            $this->assertStringContainsString('get-compatibility', (new $tool)->description(), $tool);
        }

        $instructions = (new \ReflectionClass(PrevjuServer::class))->getAttributes(Instructions::class)[0]->getArguments()[0];
        $this->assertStringContainsString('Before uploading anything, call get-compatibility', $instructions);
    }

    // --- read ---

    public function test_list_sites_shows_summary_without_password_hash(): void
    {
        PrevjuServer::tool(Tools\ListSites::class)
            ->assertOk()
            ->assertSee(['Kampagne Herbst', '"has_password":true', '"file_count":2', $this->site->url()])
            ->assertDontSee(['$2y$', 'password":"']);
    }

    public function test_get_site_lists_files_and_rejects_unknown_id(): void
    {
        PrevjuServer::tool(Tools\GetSite::class, ['site_id' => $this->site->id])
            ->assertOk()
            ->assertSee(['css/style.css', 'index.html']);

        PrevjuServer::tool(Tools\GetSite::class, ['site_id' => 999])->assertHasErrors(['No site with ID 999.']);
    }

    public function test_list_visits_for_site_and_project(): void
    {
        $project = Project::create(['name' => 'Relaunch']);
        $this->site->update(['project_id' => $project->id]);
        Visit::create(['site_id' => $this->site->id, 'kind' => Visit::VIEW, 'visitor' => 'a1b2', 'device' => 'mobile', 'browser' => 'Safari']);
        Visit::create(['project_id' => $project->id, 'kind' => Visit::VIEW, 'visitor' => 'a1b2', 'device' => 'mobile']);

        PrevjuServer::tool(Tools\ListVisits::class, ['site_id' => $this->site->id])
            ->assertOk()
            ->assertSee(['"view_count":1', '"browser":"Safari"']);
        PrevjuServer::tool(Tools\ListVisits::class, ['project_id' => $project->id])->assertOk()->assertSee('"view_count":2');
        PrevjuServer::tool(Tools\ListVisits::class, ['site_id' => 999])->assertHasErrors(['No site with ID 999.']);
        PrevjuServer::tool(Tools\ListVisits::class, [])->assertHasErrors();
    }

    // --- create / update ---

    public function test_create_site_with_and_without_password(): void
    {
        PrevjuServer::tool(Tools\CreateSite::class, ['name' => 'Relaunch Bäckerei', 'password' => 'pw'])
            ->assertOk()->assertSee('"has_password":true');
        $this->assertTrue(Hash::check('pw', Site::where('name', 'Relaunch Bäckerei')->value('password')));

        PrevjuServer::tool(Tools\CreateSite::class, ['name' => 'Offen'])->assertOk()->assertSee('"has_password":false');
        PrevjuServer::tool(Tools\CreateSite::class, [])->assertHasErrors();
    }

    public function test_update_site_renames_and_changes_or_clears_password(): void
    {
        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'name' => 'Kampagne Winter'])->assertOk();
        $this->assertSame('Kampagne Winter', $this->site->fresh()->name);
        $this->assertTrue(Hash::check('geheim', $this->site->fresh()->password), 'omitted password stays');

        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'password' => 'neu'])->assertOk();
        $this->assertTrue(Hash::check('neu', $this->site->fresh()->password));

        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'clear_password' => true])
            ->assertOk()->assertSee('"has_password":false');
        $this->assertNull($this->site->fresh()->password);
    }

    public function test_create_and_update_site_switch_client_comments(): void
    {
        PrevjuServer::tool(Tools\CreateSite::class, ['name' => 'Mit Kommentaren', 'comments_enabled' => true])->assertOk()->assertSee('"comments_enabled":true');
        $this->assertTrue(Site::where('name', 'Mit Kommentaren')->value('comments_enabled'));

        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'comments_enabled' => true])->assertOk()->assertSee('"comments_enabled":true');
        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'name' => 'x'])->assertOk()->assertSee('"comments_enabled":true');
        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'comments_enabled' => false])->assertOk()->assertSee('"comments_enabled":false');
    }

    // --- write-files ---

    public function test_write_files_adds_and_overwrites(): void
    {
        PrevjuServer::tool(Tools\WriteFiles::class, ['site_id' => $this->site->id, 'files' => [
            ['path' => 'index.html', 'content' => '<h1>v2</h1>'],
            ['path' => 'pages/about.html', 'content' => '<p>about</p>'],
        ]])->assertOk()->assertSee('"written":2');

        $this->assertSame(['css/style.css', 'index.html', 'pages/about.html'], $this->files());
        $this->assertSame('<h1>v2</h1>', File::get($this->site->dir().'/index.html'));
    }

    public function test_write_files_with_replace_keeps_only_the_new_files(): void
    {
        PrevjuServer::tool(Tools\WriteFiles::class, ['site_id' => $this->site->id, 'replace' => true, 'files' => [
            ['path' => 'index.html', 'content' => '<h1>v2</h1>'],
        ]])->assertOk();

        $this->assertSame(['index.html'], $this->files());
        $this->assertSame([], File::glob(storage_path('app/sites/abc123.*')), 'no staging dirs left behind');
    }

    public function test_write_files_rejects_traversal_and_oversize_without_touching_the_site(): void
    {
        PrevjuServer::tool(Tools\WriteFiles::class, ['site_id' => $this->site->id, 'replace' => true, 'files' => [
            ['path' => 'ok.html', 'content' => 'x'],
            ['path' => '../../evil.php', 'content' => 'x'],
        ]])->assertHasErrors(['Invalid file path: ../../evil.php']);

        PrevjuServer::tool(Tools\WriteFiles::class, ['site_id' => $this->site->id, 'files' => [
            ['path' => 'big.html', 'content' => str_repeat('x', 2 * 1024 * 1024 + 1)],
        ]])->assertHasErrors(['More than 2 MB in total. Upload larger drafts as a zip via get-upload-url.']);

        $this->assertSame(['css/style.css', 'index.html'], $this->files());
        $this->assertFileDoesNotExist(storage_path('app/evil.php'));
    }

    // --- get-upload-url + signed upload route ---

    private function uploadUrl(bool $replace = false): string
    {
        $response = PrevjuServer::tool(Tools\GetUploadUrl::class, ['site_id' => $this->site->id, 'replace' => $replace])
            ->assertOk()->assertSee('curl -fsS -F');

        return $this->toolJson($response)['upload_url'];
    }

    /** Decoded JSON body of a tool's text response. */
    private function toolJson($response): array
    {
        return json_decode((fn () => $this->content()[0])->call($response), true);
    }

    private function zip(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return new UploadedFile($path, 'draft.zip', 'application/zip', test: true);
    }

    public function test_upload_url_accepts_zip_and_single_files(): void
    {
        $url = $this->uploadUrl();

        $this->post($url, ['file' => $this->zip(['dist/index.html' => '<h1>zip</h1>', 'dist/js/app.js' => '1'])])
            ->assertOk()->assertJsonPath('file_count', 3);
        $this->assertSame(['css/style.css', 'index.html', 'js/app.js'], $this->files());

        $this->post($url, ['file' => UploadedFile::fake()->create('logo.png', 5), 'path' => 'img/logo.png'])->assertOk();
        $this->assertContains('img/logo.png', $this->files());
    }

    public function test_upload_url_with_replace_swaps_the_whole_site(): void
    {
        $this->post($this->uploadUrl(replace: true), ['file' => $this->zip(['index.html' => '<h1>v3</h1>'])])->assertOk();

        $this->assertSame(['index.html'], $this->files());
        $this->assertSame('<h1>v3</h1>', File::get($this->site->dir().'/index.html'));
    }

    public function test_broken_zip_with_replace_leaves_the_site_untouched(): void
    {
        $broken = UploadedFile::fake()->createWithContent('draft.zip', 'not a zip');

        $this->post($this->uploadUrl(replace: true), ['file' => $broken])->assertStatus(422)->assertJsonValidationErrors('file');
        $this->assertSame(['css/style.css', 'index.html'], $this->files());
        $this->assertSame([], File::glob(storage_path('app/sites/abc123.*')));
    }

    public function test_upload_url_rejects_tampered_expired_and_traversal(): void
    {
        $url = $this->uploadUrl();
        $file = fn () => UploadedFile::fake()->createWithContent('x.html', 'x');

        $this->post(str_replace('signature=', 'signature=0', $url), ['file' => $file()])->assertForbidden();
        $other = Site::create(['name' => 'Andere Site']);
        $this->post(str_replace("/upload/{$this->site->id}", "/upload/{$other->id}", $url), ['file' => $file()])->assertForbidden();
        $this->post($url.'&replace=1', ['file' => $file()])->assertForbidden(); // can't add replace to a plain URL
        $this->post($url, ['file' => $file(), 'path' => '../evil.html'])->assertStatus(422);

        $this->travel(16)->minutes();
        $this->post($url, ['file' => $file()])->assertForbidden();

        $this->assertSame(['css/style.css', 'index.html'], $this->files());
    }

    // --- destructive ---

    public function test_delete_file_and_unknown_file(): void
    {
        PrevjuServer::tool(Tools\DeleteFile::class, ['site_id' => $this->site->id, 'path' => 'css/style.css'])->assertOk();
        $this->assertSame(['index.html'], $this->files());

        PrevjuServer::tool(Tools\DeleteFile::class, ['site_id' => $this->site->id, 'path' => 'nope.html'])
            ->assertHasErrors(['File nope.html does not exist in this site.']);
    }

    public function test_clear_files_keeps_site_and_password(): void
    {
        PrevjuServer::tool(Tools\ClearFiles::class, ['site_id' => $this->site->id])->assertOk()->assertSee('"file_count":0');

        $this->assertSame([], $this->files());
        $this->assertNotNull($this->site->fresh()?->password);
    }

    public function test_delete_site_removes_record_and_folder(): void
    {
        PrevjuServer::tool(Tools\DeleteSite::class, ['site_id' => $this->site->id])->assertOk();

        $this->assertModelMissing($this->site);
        $this->assertDirectoryDoesNotExist(storage_path('app/sites/abc123'));
    }

    public function test_tool_names_mentioned_in_texts_exist(): void
    {
        $tools = (new \ReflectionClass(PrevjuServer::class))->getDefaultProperties()['tools'];
        $names = array_map(fn ($t) => (new $t)->name(), $tools);
        $texts = array_map(fn ($t) => (new $t)->description(), $tools);
        $texts[] = (new \ReflectionClass(PrevjuServer::class))->getAttributes(Instructions::class)[0]->getArguments()[0];

        preg_match_all('/\b(?:list|get|create|update|write|delete|clear|reply)-[a-z-]+/', implode("\n", $texts), $m);
        $this->assertNotEmpty($m[0]);
        $this->assertSame([], array_values(array_diff(array_unique($m[0]), $names)));
    }

    public function test_destructive_tools_are_annotated(): void
    {
        foreach ([Tools\DeleteFile::class, Tools\ClearFiles::class, Tools\DeleteSite::class] as $tool) {
            $this->assertTrue((new $tool)->toArray()['annotations']['destructiveHint'], $tool);
        }
        $this->assertTrue((new Tools\ListSites)->toArray()['annotations']['readOnlyHint']);
        $this->assertTrue((new Tools\ListProjects)->toArray()['annotations']['readOnlyHint']);
    }

    public function test_create_and_list_projects(): void
    {
        PrevjuServer::tool(Tools\CreateProject::class, ['name' => 'Studio Kurz', 'password' => 'kunde'])
            ->assertOk()->assertSee(['"has_password":true', '"site_count":0']);
        $project = Project::firstOrFail();
        $this->assertTrue(Hash::check('kunde', $project->password));

        PrevjuServer::tool(Tools\ListProjects::class)
            ->assertOk()->assertSee(['Studio Kurz', $project->url()])->assertDontSee(['$2y$', 'password":"']);
        PrevjuServer::tool(Tools\CreateProject::class, [])->assertHasErrors();
    }

    public function test_sites_move_into_and_out_of_projects(): void
    {
        $project = Project::create(['name' => 'Studio Kurz']);

        PrevjuServer::tool(Tools\CreateSite::class, ['name' => 'v2', 'project_id' => $project->id])
            ->assertOk()->assertSee('"project_id":'.$project->id);
        PrevjuServer::tool(Tools\CreateSite::class, ['name' => 'v3', 'project_id' => 999])->assertHasErrors();

        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'project_id' => $project->id])->assertOk();
        $this->assertSame($project->id, $this->site->fresh()->project_id);
        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'name' => 'x'])->assertOk();
        $this->assertSame($project->id, $this->site->fresh()->project_id, 'omitted project stays');
        PrevjuServer::tool(Tools\UpdateSite::class, ['site_id' => $this->site->id, 'clear_project' => true])
            ->assertOk()->assertSee('"project_id":null');
    }

    // --- comments ---

    private function thread(string $author, string $body, ?Site $site = null): Comment
    {
        return ($site ?? $this->site)->comments()->create(['author' => $author, 'author_name' => $author === Comment::GUEST ? 'Kunde' : null, 'body' => $body]);
    }

    public function test_list_comments_filters_by_site_project_and_status(): void
    {
        $project = Project::create(['name' => 'Relaunch']);
        $other = Site::create(['name' => 'Variante B', 'project_id' => $project->id]);
        $this->site->update(['project_id' => $project->id]);
        $outside = Site::create(['name' => 'Fremd']);
        $open = $this->thread(Comment::ADMIN, 'Logo größer');
        $done = $this->thread(Comment::ADMIN, 'Farbe');
        $done->update(['resolved_at' => now()]);
        $this->thread(Comment::GUEST, 'Text B', $other);
        $this->thread(Comment::ADMIN, 'nie zu sehen', $outside);

        PrevjuServer::tool(Tools\ListComments::class, ['site_id' => $this->site->id])
            ->assertOk()->assertSee(['Logo größer', '"site_name":"Kampagne Herbst"'])->assertDontSee(['Farbe', 'Text B', 'nie zu sehen']);
        PrevjuServer::tool(Tools\ListComments::class, ['site_id' => $this->site->id, 'status' => 'resolved'])
            ->assertOk()->assertSee('Farbe')->assertDontSee('Logo größer');
        PrevjuServer::tool(Tools\ListComments::class, ['site_id' => $this->site->id, 'status' => 'all'])
            ->assertOk()->assertSee(['Farbe', 'Logo größer']);
        PrevjuServer::tool(Tools\ListComments::class, ['project_id' => $project->id])
            ->assertOk()->assertSee(['Logo größer', 'Text B', '"site_name":"Variante B"'])->assertDontSee(['Farbe', 'nie zu sehen']);
        PrevjuServer::tool(Tools\ListComments::class, ['site_id' => $this->site->id, 'limit' => 1, 'status' => 'all'])
            ->assertOk()->assertSee('Farbe')->assertDontSee('Logo größer');

        PrevjuServer::tool(Tools\ListComments::class, ['site_id' => 999])->assertHasErrors(['No site with ID 999.']);
        PrevjuServer::tool(Tools\ListComments::class, ['project_id' => 999])->assertHasErrors(['No project with ID 999.']);
        PrevjuServer::tool(Tools\ListComments::class, ['site_id' => $this->site->id, 'status' => 'neu'])->assertHasErrors();
        PrevjuServer::tool(Tools\ListComments::class, [])->assertHasErrors();
        $this->assertTrue((new Tools\ListComments)->toArray()['annotations']['readOnlyHint']);
    }

    public function test_list_comments_marks_guest_text_untrusted_and_visibility_follows_first_author(): void
    {
        $guest = $this->thread(Comment::GUEST, 'vom Kunden');
        $guest->replies()->create(['site_id' => $this->site->id, 'author' => Comment::ADMIN, 'body' => 'Antwort Admin']);
        $admin = $this->thread(Comment::ADMIN, 'intern');
        $admin->replies()->create(['site_id' => $this->site->id, 'author' => Comment::GUEST, 'author_name' => 'X', 'body' => 'Gast-Antwort']);
        $admin->update(['page' => './kontakt.html', 'anchor' => ['selector' => 'h1', 'html' => '<h1>', 'text' => 'Hi', 'x' => 0.5, 'y' => 0.5, 'viewport' => 1280]]);

        foreach ([false, true] as $enabled) {
            $this->site->update(['comments_enabled' => $enabled]);
            $byId = collect($this->list())->keyBy('id');

            $this->assertTrue($byId[$guest->id]['untrusted']);
            $this->assertTrue($byId[$guest->id]['visible_to_client'], 'guest thread is for the client, switch or not');
            $this->assertFalse($byId[$guest->id]['replies'][0]['untrusted']);
            $this->assertFalse($byId[$admin->id]['untrusted']);
            $this->assertFalse($byId[$admin->id]['visible_to_client']);
            $this->assertTrue($byId[$admin->id]['replies'][0]['untrusted']);
            $this->assertSame('./kontakt.html', $byId[$admin->id]['page']);
            $this->assertSame('h1', $byId[$admin->id]['anchor']['selector']);
            $this->assertNull($byId[$guest->id]['anchor']);
        }
    }

    private function list(array $args = []): array
    {
        $tool = new Tools\ListComments;
        $response = $tool->handle(new Request(['site_id' => $this->site->id, 'status' => 'all', ...$args]));

        return json_decode((string) $response->content(), true)['comments'];
    }

    public function test_reply_comment_answers_resolves_and_reopens_with_the_token_name(): void
    {
        $thread = $this->thread(Comment::GUEST, 'Logo größer');
        $user = User::factory()->create();
        $user->withAccessToken($user->createToken('Claude Code')->accessToken);

        PrevjuServer::actingAs($user)->tool(Tools\ReplyComment::class, ['comment_id' => $thread->id, 'body' => 'Ist größer.', 'resolved' => true])
            ->assertOk()->assertSee(['Ist größer.', '"resolved":true', '"author":"agent"', '"author_name":"Claude Code"']);
        $reply = $thread->replies()->sole();
        $this->assertSame(Comment::AGENT, $reply->author);
        $this->assertSame('Claude Code', $reply->author_name);
        $this->assertNotNull($thread->fresh()->resolved_at);

        // a reply without resolved keeps the status
        PrevjuServer::actingAs($user)->tool(Tools\ReplyComment::class, ['comment_id' => $thread->id, 'body' => 'Noch was.'])->assertOk();
        $this->assertNotNull($thread->fresh()->resolved_at);

        PrevjuServer::tool(Tools\ReplyComment::class, ['comment_id' => $thread->id, 'resolved' => false])->assertOk()->assertSee('"resolved":false');
        $this->assertNull($thread->fresh()->resolved_at);
        $this->assertSame(2, $thread->replies()->count());

        // guests see "team", never the token's name
        $this->site->update(['comments_enabled' => true]);
        auth()->forgetGuards();
        $this->withSession(['site.'.$this->site->id => true])->get('/view/abc123')
            ->assertInertia(fn (Assert $page) => $page->where('comments.0.replies.0.author', 'team')->where('comments.0.replies.0.author_name', null))
            ->assertDontSee('Claude Code');
    }

    public function test_reply_comment_rejects_missing_input_unknown_ids_and_replies(): void
    {
        $thread = $this->thread(Comment::ADMIN, 'intern');
        $reply = $thread->replies()->create(['site_id' => $this->site->id, 'author' => Comment::ADMIN, 'body' => 'r']);

        PrevjuServer::tool(Tools\ReplyComment::class, ['comment_id' => $thread->id])->assertHasErrors(['Give body, resolved or both.']);
        PrevjuServer::tool(Tools\ReplyComment::class, ['comment_id' => $thread->id, 'body' => '  '])->assertHasErrors(['Give body, resolved or both.']);
        PrevjuServer::tool(Tools\ReplyComment::class, ['comment_id' => 999, 'body' => 'x'])->assertHasErrors(['No comment with ID 999.']);
        PrevjuServer::tool(Tools\ReplyComment::class, ['comment_id' => $reply->id, 'body' => 'x'])->assertHasErrors(["Comment {$reply->id} is a reply."]);
        PrevjuServer::tool(Tools\ReplyComment::class, ['body' => 'x'])->assertHasErrors();
        $this->assertSame(1, Comment::where('parent_id', $thread->id)->count());
    }
}
