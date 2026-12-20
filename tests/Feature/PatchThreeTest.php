<?php

namespace Tests\Feature;

use App\Livewire\Settings\Roles;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

/**
 * Regression cover for the three defects found in the patched build:
 * Livewire's root-relative update endpoint, the tenant context lost on every
 * component update (settings/roles 500), and the login screen chrome.
 */
class PatchThreeTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_livewire_update_endpoint_is_absolute_so_a_subfolder_install_can_post_to_it(): void
    {
        $html = $this->get('/ar/login')->assertOk()->getContent();

        $this->assertStringContainsString('data-update-uri="'.url('/livewire/update').'"', $html);
        $this->assertStringNotContainsString('data-update-uri="/livewire/update"', $html);
    }

    public function test_tenant_and_locale_middleware_run_on_livewire_updates(): void
    {
        $persistent = app(\Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware::class)->getPersistentMiddleware();

        $this->assertContains(\App\Http\Middleware\ResolveTenant::class, $persistent);
        $this->assertContains(\App\Http\Middleware\EnsureTenantIsActive::class, $persistent);
        $this->assertContains(\App\Http\Middleware\SetLocaleFromRoute::class, $persistent);
    }

    public function test_roles_screen_opens(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'roles-open@test.test');

        $this->actingAsTenant($user)->get('/ar/settings/roles')->assertOk()->assertSee('الأدوار');
    }

    public function test_roles_actions_create_edit_and_delete(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'roles-actions@test.test');
        $this->actingAsTenant($user);

        Livewire::test(Roles::class)
            ->call('create')
            ->set('name', 'sales_lead')
            ->set('label_ar', 'قائد مبيعات')
            ->set('permissions', ['leads.view'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $role = Role::where('tenant_id', $tenant->id)->where('name', 'sales_lead')->firstOrFail();
        $this->assertSame(['leads.view'], $role->permissions->pluck('name')->all());

        Livewire::test(Roles::class)
            ->call('edit', $role->id)
            ->assertSet('label_ar', 'قائد مبيعات')
            ->set('label_ar', 'قائد فريق المبيعات')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('قائد فريق المبيعات', $role->fresh()->label_ar);

        Livewire::test(Roles::class)->call('delete', $role->id);

        $this->assertNull(Role::find($role->id));
    }

    public function test_login_screen_has_the_language_switcher_on_top_and_a_password_toggle(): void
    {
        $html = $this->get('/ar/login')->assertOk()->getContent();

        $switcher = strpos($html, 'flex justify-center');
        $card = strpos($html, 'rounded-2xl bg-white');

        $this->assertNotFalse($switcher);
        $this->assertNotFalse($card);
        $this->assertLessThan($card, $switcher, 'The language switcher should render above the login card.');
        $this->assertStringContainsString('العربية', $html);

        $this->assertStringContainsString('data-password-toggle="#password"', $html);
        $this->assertStringContainsString('data-processing-label="'.__('crm.common.processing').'"', $html);
    }

    public function test_english_login_screen_still_works(): void
    {
        $html = $this->get('/en/login')->assertOk()->getContent();

        $this->assertStringContainsString('dir="ltr"', $html);
        $this->assertStringContainsString('data-password-toggle="#password"', $html);
    }
}
