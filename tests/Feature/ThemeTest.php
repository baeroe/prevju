<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_switch_sets_cookie_and_goes_back(): void
    {
        $this->from('/en/sites')->get('/theme/dark')->assertRedirect('/en/sites')->assertCookie('theme', 'dark');
        $this->from('/en/sites')->get('/theme/light')->assertCookie('theme', 'light');
    }

    public function test_system_forgets_the_cookie(): void
    {
        $this->withCookie('theme', 'dark')->get('/theme/system')->assertCookieExpired('theme');
    }

    public function test_unknown_mode_is_404(): void
    {
        $this->get('/theme/blue')->assertNotFound();
    }

    public function test_switch_redirects_back_only_inside_the_app(): void
    {
        $this->withHeader('Referer', 'https://evil.example/phish')->get('/theme/dark')->assertRedirect(url('/'));
    }

    public function test_admin_and_password_page_render_data_theme(): void
    {
        Site::create(['name' => 'Test', 'slug' => 'thm123', 'password' => Hash::make('x')]);
        $this->withCookie('theme', 'light')->get('/s/thm123/')->assertSee('data-theme="light"', false);

        $this->actingAs(User::factory()->create())->withCookie('theme', 'dark')->get('/en/projects')
            ->assertSee('data-theme="dark"', false)
            ->assertSee('<meta name="theme-color" content="#10171f">', false)
            ->assertDontSee('prefers-color-scheme: light', false)
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'dark'));
    }

    public function test_without_or_with_invalid_cookie_follows_the_device(): void
    {
        $this->get('/en/login')->assertDontSee('data-theme', false)
            ->assertInertia(fn (Assert $page) => $page->where('theme', 'system'));

        $this->withCookie('theme', '"><script>')->get('/en/login')
            ->assertDontSee('data-theme', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false);
    }
}
