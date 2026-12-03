<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Site;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->project = Project::create(['name' => 'Bäckerei Kurz', 'slug' => 'revproj']);
        $this->travel(-2)->days();
        $this->site('revv1');
        $this->travelBack();
        $this->site('revv2');
    }

    protected function tearDown(): void
    {
        foreach (Site::all() as $site) {
            File::deleteDirectory($site->dir());
        }
        parent::tearDown();
    }

    private function site(string $slug, ?string $password = null, ?Project $project = null): Site
    {
        $site = Site::create(['name' => $slug, 'slug' => $slug, 'project_id' => ($project ?? $this->project)->id, 'password' => $password ? Hash::make($password) : null]);
        $site->writeFiles(['index.html' => "<h1>{$slug}</h1>"]);

        return $site;
    }

    public function test_summary_has_the_view_of_the_site_never_the_project(): void
    {
        $this->assertSame(url('/view/revv1'), Site::firstWhere('slug', 'revv1')->summary()['review_url']);
    }

    public function test_view_shows_guests_no_other_sites(): void
    {
        $this->get('/view/revv1')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('review')
            ->where('site.name', 'revv1')
            ->where('site.url', Site::firstWhere('slug', 'revv1')->url())
            ->where('sites', null)
            ->where('project', null)
            ->where('admin_url', null)
            ->where('login_url', url('/view/revv1/login')));

        $this->get('/view/unknown')->assertNotFound();
    }

    public function test_view_shows_the_admin_the_other_sites_of_the_project(): void
    {
        $this->actingAs(User::factory()->create());
        $site = Site::firstWhere('slug', 'revv1');

        $this->get('/view/revv1')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('sites', 2)
            ->where('sites.0.url', url('/view/revv2'))
            ->where('sites.1.current', true)
            ->where('admin_url', route('sites.show', ['locale' => 'en', 'site' => $site]))
            ->where('login_url', null));
    }

    public function test_project_view_has_the_switcher_newest_first(): void
    {
        Site::create(['name' => 'leer', 'slug' => 'revempty', 'project_id' => $this->project->id]);

        $this->get('/project/revproj/revv1')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('review')
            ->where('project.url', url('/project/revproj'))
            ->has('sites', 2)
            ->where('sites.0.name', 'revv2')
            ->where('sites.0.url', url('/project/revproj/revv2'))
            ->where('sites.0.current', false)
            ->where('sites.1.current', true));
    }

    public function test_project_view_of_a_foreign_site_is_404(): void
    {
        $other = Project::create(['name' => 'Fremd', 'slug' => 'otherproj']);
        $this->site('revforeign', project: $other);
        Site::create(['name' => 'ohne', 'slug' => 'revnone']);

        $this->get('/project/revproj/revforeign')->assertNotFound();
        $this->get('/project/revproj/revnone')->assertNotFound();
        $this->get('/project/unknown/revv1')->assertNotFound();
    }

    public function test_site_password_leads_back_into_the_view(): void
    {
        $this->site('revlocked', 'geheim');

        $this->get('/view/revlocked')->assertUnauthorized()->assertSee(route('site.unlock', 'revlocked'));
        $this->from('/view/revlocked')->post('/s/revlocked', ['password' => 'geheim'])->assertRedirect(url('/view/revlocked'));
        $this->get('/view/revlocked')->assertOk();
    }

    public function test_unlock_without_or_with_foreign_origin_goes_to_the_site(): void
    {
        $this->site('revlocked', 'geheim');

        $this->post('/s/revlocked', ['password' => 'geheim'])->assertRedirect(Site::firstWhere('slug', 'revlocked')->url());
        $this->withHeader('Referer', 'https://evil.example/phish')->post('/s/revlocked', ['password' => 'geheim'])->assertRedirect(Site::firstWhere('slug', 'revlocked')->url());
    }

    public function test_unlocking_a_subpage_returns_there(): void
    {
        $this->site('revlocked', 'geheim');

        $this->from('/s/revlocked/about.html')->post('/s/revlocked', ['password' => 'geheim'])->assertRedirect(url('/s/revlocked/about.html'));
    }

    public function test_project_password_first_then_site_password(): void
    {
        $this->project->update(['password' => Hash::make('projekt')]);
        $this->site('revlocked', 'geheim');

        $this->get('/project/revproj/revlocked')->assertUnauthorized()->assertSee(route('project.unlock', 'revproj'));
        $this->from('/project/revproj/revlocked')->post('/project/revproj', ['password' => 'projekt'])->assertRedirect(url('/project/revproj/revlocked'));
        // as everywhere, a protected project's password opens its protected sites too
        $this->get('/project/revproj/revlocked')->assertOk();
    }

    public function test_site_password_in_an_open_project_view(): void
    {
        $this->site('revlocked', 'geheim');

        $this->get('/project/revproj/revlocked')->assertUnauthorized()->assertSee(route('site.unlock', 'revlocked'));
        $this->from('/project/revproj/revlocked')->post('/s/revlocked', ['password' => 'geheim'])->assertRedirect(url('/project/revproj/revlocked'));
        $this->get('/project/revproj/revlocked')->assertOk();
    }

    public function test_project_unlock_without_origin_goes_to_the_project(): void
    {
        $this->project->update(['password' => Hash::make('projekt')]);

        $this->post('/project/revproj', ['password' => 'projekt'])->assertRedirect(url('/project/revproj'));
        $this->withHeader('Referer', 'https://evil.example/phish')->post('/project/revproj', ['password' => 'projekt'])->assertRedirect(url('/project/revproj'));
    }

    public function test_sign_in_from_the_view_returns_to_the_view(): void
    {
        User::factory()->create(['email' => 'a@b.de', 'password' => Hash::make('secret123')]);

        $this->get('/project/revproj/revv1/login')->assertRedirect('/en/login');
        $this->post('/en/login', ['email' => 'a@b.de', 'password' => 'secret123'])->assertRedirect(url('/project/revproj/revv1/login'));
        $this->get('/project/revproj/revv1/login')->assertRedirect(url('/project/revproj/revv1'));
        $this->get('/view/revv1/login')->assertRedirect(url('/view/revv1'));
    }

    public function test_project_page_cards_open_the_view(): void
    {
        $this->get('/project/revproj')->assertInertia(fn (Assert $page) => $page->where('sites.0.view_url', url('/project/revproj/revv2')));
    }

    public function test_a_visit_through_the_view_is_one_visit_with_the_external_origin(): void
    {
        $this->get('/view/revv1', ['User-Agent' => self::IPHONE, 'Referer' => 'https://mail.google.com/mail/u/0/'])->assertOk();
        $this->assertSame(0, Visit::count());

        $this->get('/s/revv1/index.html', ['User-Agent' => self::IPHONE, 'Referer' => url('/view/revv1')])->assertOk();
        $this->get('/s/revv1/index.html', ['User-Agent' => self::IPHONE, 'Referer' => url('/view/revv1')])->assertOk();

        $this->assertSame(['mail.google.com', null], Visit::orderBy('id')->pluck('referrer')->all());
    }

    public function test_unchanged_file_is_304_and_replaced_file_200(): void
    {
        $first = $this->get('/s/revv1/index.html');
        $first->assertOk()->assertHeader('ETag');
        $this->assertStringContainsString('no-cache', $first->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $first->headers->get('Cache-Control'));

        $this->get('/s/revv1/index.html', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);

        Site::firstWhere('slug', 'revv1')->writeFiles(['index.html' => '<h1>neu</h1>'], replace: true);
        $after = $this->get('/s/revv1/index.html', ['If-None-Match' => $first->headers->get('ETag')]);
        $after->assertOk();
        $this->assertSame('<h1>neu</h1>', $after->streamedContent());
    }
}
