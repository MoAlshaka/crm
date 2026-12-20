<?php

namespace Tests\Concerns;

use App\Models\Role;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RoleProvisioner;
use App\Services\TenantProvisioner;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Hash;

trait CreatesTenant
{
    protected function makeTenant(string $name = 'شركة الاختبار', string $slug = 'test-co'): Tenant
    {
        $tenant = Tenant::create([
            'name' => $name,
            'slug' => $slug,
            'email' => $slug.'@example.test',
            'currency' => 'EGP',
            'timezone' => 'Africa/Cairo',
            'locale' => 'ar',
            'status' => 'active',
            'invoice_prefix' => 'INV',
            'quote_prefix' => 'QTN',
            'default_tax_rate' => 14,
        ]);

        app(TenantProvisioner::class)->provision($tenant);

        return $tenant;
    }

    protected function makeUser(Tenant $tenant, string $role = 'owner', string $email = null, array $attributes = []): User
    {
        app(RoleProvisioner::class)->syncPermissions();

        $user = User::create(array_merge([
            'tenant_id' => $tenant->id,
            'name' => 'مستخدم '.$role,
            'email' => $email ?? $role.'-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'is_active' => true,
            'locale' => 'ar',
        ], $attributes));

        $roleModel = Role::where('tenant_id', $tenant->id)->where('name', $role)->firstOrFail();
        $user->syncRoles([$roleModel]);

        return $user;
    }

    protected function actingAsTenant(User $user): static
    {
        app(TenantContext::class)->set($user->tenant);

        return $this->actingAs($user);
    }

    protected function makeTeam(Tenant $tenant, User $manager, string $name = 'فريق المبيعات'): Team
    {
        return Team::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'manager_id' => $manager->id,
        ]);
    }
}
