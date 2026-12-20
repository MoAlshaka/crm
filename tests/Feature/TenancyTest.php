<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Stage;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/ar/dashboard')->assertRedirect();
    }

    public function test_a_user_can_login_and_see_the_dashboard(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');

        $response = $this->post('/ar/login', [
            'email' => 'owner@test.test',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_records_are_scoped_to_the_current_tenant(): void
    {
        $tenantA = $this->makeTenant('شركة أ', 'tenant-a');
        $tenantB = $this->makeTenant('شركة ب', 'tenant-b');

        $userA = $this->makeUser($tenantA, 'owner', 'a@test.test');
        $userB = $this->makeUser($tenantB, 'owner', 'b@test.test');

        app(TenantContext::class)->set($tenantA);
        $companyA = Company::create(['name' => 'عميل أ', 'owner_id' => $userA->id, 'tenant_id' => $tenantA->id]);

        app(TenantContext::class)->set($tenantB);
        $this->assertSame(0, Company::count());

        $this->actingAsTenant($userB);
        $this->get('/ar/companies/'.$companyA->id)->assertNotFound();
        $this->get('/ar/companies')->assertOk()->assertDontSee('عميل أ');
    }

    public function test_contact_from_another_tenant_cannot_be_opened_or_edited(): void
    {
        $tenantA = $this->makeTenant('شركة أ', 'tenant-a');
        $tenantB = $this->makeTenant('شركة ب', 'tenant-b');
        $userA = $this->makeUser($tenantA, 'owner', 'a@test.test');
        $userB = $this->makeUser($tenantB, 'owner', 'b@test.test');

        app(TenantContext::class)->set($tenantA);
        $contact = Contact::create([
            'first_name' => 'محمد', 'last_name' => 'علي', 'owner_id' => $userA->id, 'tenant_id' => $tenantA->id,
        ]);

        $this->actingAsTenant($userB);
        $this->get('/ar/contacts/'.$contact->id)->assertNotFound();
        $this->get('/ar/contacts/'.$contact->id.'/edit')->assertNotFound();
    }

    public function test_suspended_tenant_users_are_logged_out(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $tenant->update(['status' => 'suspended']);

        $this->actingAs($user);
        $this->get('/ar/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tenant_cannot_see_other_tenant_pipelines(): void
    {
        $tenantA = $this->makeTenant('شركة أ', 'tenant-a');
        $tenantB = $this->makeTenant('شركة ب', 'tenant-b');

        app(TenantContext::class)->set($tenantA);
        $this->assertSame(3, Pipeline::count());

        app(TenantContext::class)->set($tenantB);
        $this->assertSame(3, Pipeline::count());
        $this->assertNotSame(
            Pipeline::pluck('id')->all(),
            Pipeline::withoutGlobalScope('tenant')->where('tenant_id', $tenantA->id)->pluck('id')->all()
        );
    }
}
