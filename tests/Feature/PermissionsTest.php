<?php

namespace Tests\Feature;

use App\Models\CustomField;
use App\Models\Team;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenant;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use CreatesTenant, RefreshDatabase;

    public function test_sales_rep_cannot_open_settings_or_manage_users(): void
    {
        $tenant = $this->makeTenant();
        $sales = $this->makeUser($tenant, 'sales', 'sales@test.test');
        $this->actingAsTenant($sales);

        $this->get('/ar/settings/users')->assertForbidden();
        $this->get('/ar/settings/roles')->assertForbidden();
        $this->get('/ar/settings/company')->assertForbidden();
    }

    public function test_sales_rep_can_work_with_contacts_but_not_delete_companies(): void
    {
        $tenant = $this->makeTenant();
        $sales = $this->makeUser($tenant, 'sales', 'sales@test.test');
        $this->actingAsTenant($sales);

        $this->get('/ar/contacts')->assertOk();
        $this->get('/ar/contacts/create')->assertOk();
        $this->assertFalse($sales->can('companies.delete'));
        $this->assertTrue($sales->can('contacts.create'));
    }

    public function test_accountant_can_manage_invoices_but_not_contacts_creation(): void
    {
        $tenant = $this->makeTenant();
        $accountant = $this->makeUser($tenant, 'accountant', 'acc@test.test');
        $this->actingAsTenant($accountant);

        $this->get('/ar/invoices')->assertOk();
        $this->get('/ar/contacts/create')->assertForbidden();
        $this->assertTrue($accountant->can('payments.create'));
        $this->assertFalse($accountant->can('deals.create'));
    }

    public function test_owner_role_holds_every_permission(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner', 'owner@test.test');

        foreach (\App\Services\RoleProvisioner::allPermissions() as $permission) {
            $this->assertTrue($owner->can($permission), "Owner is missing {$permission}");
        }
    }

    public function test_tenant_admin_can_create_a_custom_role_and_assign_permissions(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($owner);

        \Livewire\Livewire::test(\App\Livewire\Settings\Roles::class)
            ->call('create')
            ->set('name', 'marketing')
            ->set('label_ar', 'التسويق')
            ->set('permissions', ['contacts.view', 'leads.view'])
            ->call('save')
            ->assertHasNoErrors();

        $role = \App\Models\Role::where('tenant_id', $tenant->id)->where('name', 'marketing')->first();
        $this->assertNotNull($role);
        $this->assertEqualsCanonicalizing(['contacts.view', 'leads.view'], $role->permissions->pluck('name')->all());
    }

    public function test_teams_can_be_created_with_a_manager_and_members(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $sales = $this->makeUser($tenant, 'sales', 'sales@test.test');
        $this->actingAsTenant($owner);

        \Livewire\Livewire::test(\App\Livewire\Settings\Teams::class)
            ->call('create')
            ->set('name', 'فريق القاهرة')
            ->set('manager_id', $owner->id)
            ->call('save')
            ->assertHasNoErrors();

        $team = Team::where('name', 'فريق القاهرة')->first();
        $this->assertNotNull($team);

        \Livewire\Livewire::test(\App\Livewire\Settings\Teams::class)
            ->call('addMember', $team->id, $sales->id);

        $this->assertSame($team->id, $sales->fresh()->team_id);
    }

    public function test_custom_fields_can_be_managed_per_entity(): void
    {
        $tenant = $this->makeTenant();
        $owner = $this->makeUser($tenant, 'owner', 'owner@test.test');
        $this->actingAsTenant($owner);

        \Livewire\Livewire::test(\App\Livewire\Settings\CustomFields::class)
            ->call('create')
            ->set('entity', 'contact')
            ->set('key', 'vip_level')
            ->set('label_ar', 'مستوى العميل')
            ->set('label_en', 'VIP level')
            ->set('type', 'select')
            ->set('options', "ذهبي\nفضي")
            ->call('save')
            ->assertHasNoErrors();

        $field = CustomField::where('key', 'vip_level')->first();
        $this->assertNotNull($field);
        $this->assertSame(['ذهبي', 'فضي'], $field->optionList());
    }

    public function test_suspended_company_cannot_login(): void
    {
        $tenant = $this->makeTenant();
        $this->makeUser($tenant, 'owner', 'owner@test.test');
        $tenant->update(['status' => 'suspended']);

        $this->post('/ar/login', ['email' => 'owner@test.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
