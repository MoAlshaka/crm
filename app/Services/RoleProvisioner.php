<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Tenant;
use Spatie\Permission\Models\Permission;

class RoleProvisioner
{
    public static function groups(): array
    {
        return [
            'dashboard' => ['dashboard.view'],
            'companies' => ['companies.view', 'companies.create', 'companies.edit', 'companies.delete'],
            'contacts' => ['contacts.view', 'contacts.create', 'contacts.edit', 'contacts.delete'],
            'leads' => ['leads.view', 'leads.create', 'leads.edit', 'leads.delete', 'leads.convert'],
            'deals' => ['deals.view', 'deals.create', 'deals.edit', 'deals.delete'],
            'pipelines' => ['pipelines.manage'],
            'activities' => ['activities.view', 'activities.create', 'activities.edit', 'activities.delete'],
            'products' => ['products.view', 'products.create', 'products.edit', 'products.delete'],
            'quotes' => ['quotes.view', 'quotes.create', 'quotes.edit', 'quotes.delete', 'quotes.export'],
            'invoices' => ['invoices.view', 'invoices.create', 'invoices.edit', 'invoices.delete', 'invoices.export'],
            'payments' => ['payments.create'],
            'inbox' => ['inbox.view', 'inbox.reply', 'inbox.assign', 'inbox.close'],
            'orders' => [
                'orders.view', 'orders.create', 'orders.edit', 'orders.change_status', 'orders.delete',
            ],
            'whatsapp' => ['whatsapp.manage'],
            'settings' => [
                'settings.view', 'users.manage', 'roles.manage', 'teams.manage',
                'custom_fields.manage', 'import.execute', 'export.execute', 'audit.view',
            ],
        ];
    }

    public static function allPermissions(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    public static function roleDefinitions(): array
    {
        $all = self::allPermissions();

        $notForManager = ['users.manage', 'roles.manage', 'whatsapp.manage'];

        return [
            'owner' => [
                'label_ar' => 'مدير الشركة',
                'label_en' => 'Owner',
                'permissions' => $all,
            ],
            'manager' => [
                'label_ar' => 'مدير مبيعات',
                'label_en' => 'Sales Manager',
                'permissions' => array_values(array_diff($all, $notForManager)),
            ],
            'sales' => [
                'label_ar' => 'مندوب مبيعات',
                'label_en' => 'Sales Rep',
                'permissions' => [
                    'dashboard.view',
                    'companies.view', 'companies.create', 'companies.edit',
                    'contacts.view', 'contacts.create', 'contacts.edit', 'contacts.delete',
                    'leads.view', 'leads.create', 'leads.edit', 'leads.convert',
                    'deals.view', 'deals.create', 'deals.edit', 'deals.delete',
                    'activities.view', 'activities.create', 'activities.edit', 'activities.delete',
                    'products.view',
                    'quotes.view', 'quotes.create', 'quotes.edit', 'quotes.export',
                    'invoices.view',
                    'inbox.view', 'inbox.reply', 'inbox.assign',
                    'orders.view', 'orders.create', 'orders.change_status',
                    'export.execute',
                ],
            ],
            'support' => [
                'label_ar' => 'خدمة العملاء',
                'label_en' => 'Support',
                'permissions' => [
                    'dashboard.view',
                    'companies.view',
                    'contacts.view', 'contacts.create', 'contacts.edit',
                    'leads.view',
                    'deals.view',
                    'activities.view', 'activities.create', 'activities.edit',
                    'inbox.view', 'inbox.reply', 'inbox.assign', 'inbox.close',
                    'orders.view',
                ],
            ],
            'accountant' => [
                'label_ar' => 'محاسب',
                'label_en' => 'Accountant',
                'permissions' => [
                    'dashboard.view',
                    'companies.view', 'contacts.view',
                    'products.view', 'products.create', 'products.edit',
                    'quotes.view', 'quotes.export',
                    'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.export',
                    'payments.create',
                    'orders.view', 'orders.change_status',
                    'export.execute',
                ],
            ],
        ];
    }

    public function syncPermissions(): void
    {
        foreach (self::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    public function provision(Tenant $tenant): void
    {
        $this->syncPermissions();

        foreach (self::roleDefinitions() as $name => $definition) {
            $role = Role::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $name, 'guard_name' => 'web'],
                ['label_ar' => $definition['label_ar'], 'is_system' => true]
            );

            $role->syncPermissions($definition['permissions']);
        }

        app()->forgetInstance('permission.cache');
    }
}
