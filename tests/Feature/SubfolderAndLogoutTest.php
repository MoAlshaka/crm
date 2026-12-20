<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

/**
 * The app is often served from a subfolder of htdocs (XAMPP), where Livewire's
 * default root-relative script URL 404s and nothing interactive loads.
 */
class SubfolderAndLogoutTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_livewire_script_url_is_absolute_so_it_survives_a_subfolder_install(): void
    {
        $response = $this->get('/ar/login');

        $response->assertOk();

        $html = $response->getContent();

        $this->assertStringContainsString(url('/livewire/livewire.js'), $html);
        $this->assertStringNotContainsString('src="/livewire/livewire.js', $html);
    }

    public function test_logout_is_reachable_without_javascript(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'logout@test.test');

        $response = $this->actingAsTenant($user)->get('/ar/leads');

        $response->assertOk();

        $html = $response->getContent();

        // A plain form post, not an Alpine dropdown.
        $this->assertStringContainsString('action="'.route('logout').'"', $html);
        $this->assertStringContainsString('method="POST"', $html);
        $this->assertStringContainsString('تسجيل الخروج', $html);
        $this->assertStringContainsString('<details', $html);
    }

    public function test_logout_still_works_as_a_plain_post(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'logout2@test.test');

        $this->actingAsTenant($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
