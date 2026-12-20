<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['name' => 'الباقة الأساسية', 'code' => 'starter', 'price_monthly' => 750, 'price_yearly' => 7500, 'max_users' => 5, 'max_contacts' => 2000, 'sort_order' => 1],
            ['name' => 'الباقة الاحترافية', 'code' => 'professional', 'price_monthly' => 1500, 'price_yearly' => 15000, 'max_users' => 20, 'max_contacts' => 20000, 'sort_order' => 2],
            ['name' => 'باقة المؤسسات', 'code' => 'enterprise', 'price_monthly' => 3500, 'price_yearly' => 35000, 'max_users' => null, 'max_contacts' => null, 'sort_order' => 3],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['code' => $plan['code']], $plan + ['is_active' => true]);
        }
    }
}
