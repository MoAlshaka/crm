<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_a_missing_page_renders_the_custom_404_with_both_buttons(): void
    {
        $response = $this->get('/ar/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertSee(__('crm.errors.404_title', [], 'ar'), false);
        $response->assertSee(__('crm.errors.back_home', [], 'ar'), false);
        $response->assertSee(__('crm.errors.go_back', [], 'ar'), false);
        $response->assertSee('dir="rtl"', false);
    }

    public function test_the_404_page_follows_the_english_locale_too(): void
    {
        $response = $this->get('/en/this-page-does-not-exist');

        $response->assertNotFound();
        $response->assertSee(__('crm.errors.404_title', [], 'en'), false);
        $response->assertSee('dir="ltr"', false);
    }

    public function test_the_500_view_renders_with_both_buttons(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString(__('crm.errors.500_title', [], 'ar'), $html);
        $this->assertStringContainsString(__('crm.errors.back_home', [], 'ar'), $html);
        $this->assertStringContainsString(__('crm.errors.go_back', [], 'ar'), $html);
    }

    public function test_a_forbidden_response_uses_the_custom_403_page(): void
    {
        $tenant = $this->makeTenant();
        $sales = $this->makeUser($tenant, 'sales', 'sales-403@test.test');

        $response = $this->actingAsTenant($sales)->get('/ar/settings/users');

        $response->assertForbidden();
        $response->assertSee(__('crm.errors.403_title', [], 'ar'), false);
    }
}
