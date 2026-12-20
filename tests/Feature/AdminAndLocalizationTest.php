<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class AdminAndLocalizationTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_platform_admin_can_login_and_see_companies(): void
    {
        Admin::create(['name' => 'مدير', 'email' => 'admin@test.test', 'password' => Hash::make('password')]);

        $this->post('/ar/admin/login', ['email' => 'admin@test.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs(Admin::first(), 'admin');
        $this->get('/ar/admin/companies')->assertOk();
        $this->get('/ar/admin/plans')->assertOk();
    }

    public function test_tenant_user_cannot_open_the_platform_admin_area(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');

        $this->actingAs($user)->get('/ar/admin/companies')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_company_with_an_owner_and_roles(): void
    {
        Admin::create(['name' => 'مدير', 'email' => 'admin@test.test', 'password' => Hash::make('password')]);
        Plan::create(['name' => 'أساسية', 'code' => 'basic', 'price_monthly' => 100, 'price_yearly' => 1000]);

        $this->actingAs(Admin::first(), 'admin');

        \Livewire\Livewire::test(\App\Livewire\Admin\Companies::class)
            ->call('create')
            ->set('name', 'شركة جديدة')
            ->set('slug', 'new-co')
            ->set('owner_name', 'مالك الشركة')
            ->set('owner_email', 'newowner@test.test')
            ->set('owner_password', 'secret123')
            ->call('save')
            ->assertHasNoErrors();

        $tenant = Tenant::where('slug', 'new-co')->first();
        $this->assertNotNull($tenant);

        $owner = User::where('email', 'newowner@test.test')->first();
        $this->assertNotNull($owner);
        $this->assertSame($tenant->id, $owner->tenant_id);
        $this->assertTrue($owner->hasRole('owner'));
        $this->assertGreaterThan(0, \App\Models\Pipeline::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count());
    }

    public function test_admin_can_suspend_and_reactivate_a_company(): void
    {
        Admin::create(['name' => 'مدير', 'email' => 'admin@test.test', 'password' => Hash::make('password')]);
        $tenant = $this->makeTenant();
        $this->actingAs(Admin::first(), 'admin');

        \Livewire\Livewire::test(\App\Livewire\Admin\Companies::class)->call('toggleStatus', $tenant->id);
        $this->assertSame('suspended', $tenant->fresh()->status);

        \Livewire\Livewire::test(\App\Livewire\Admin\Companies::class)->call('toggleStatus', $tenant->id);
        $this->assertSame('active', $tenant->fresh()->status);
    }

    public function test_both_locales_render_the_dashboard(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        $this->get('/ar/dashboard')->assertOk()->assertSee('لوحة التحكم');
        $this->get('/en/dashboard')->assertOk()->assertSee('Dashboard');
    }

    public function test_arabic_layout_is_rtl_and_english_is_ltr(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        $this->get('/ar/contacts')->assertSee('dir="rtl"', false);
        $this->get('/en/contacts')->assertSee('dir="ltr"', false);
    }

    public function test_language_switcher_keeps_the_current_page(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($user);

        $this->get('/ar/contacts')->assertOk()->assertSee('/en/contacts', false);
    }
}
