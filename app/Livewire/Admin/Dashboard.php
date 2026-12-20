<?php

namespace App\Livewire\Admin;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    public function render()
    {
        $tenants = Tenant::query();

        return view('livewire.admin.dashboard', [
            'totalTenants' => (clone $tenants)->count(),
            'activeTenants' => (clone $tenants)->where('status', 'active')->count(),
            'trialTenants' => (clone $tenants)->where('status', 'trial')->count(),
            'suspendedTenants' => (clone $tenants)->where('status', 'suspended')->count(),
            'totalUsers' => User::query()->count(),
            'recentTenants' => Tenant::query()->with('plan')->latest()->limit(8)->get(),
            'planStats' => Tenant::query()->selectRaw('plan_id, count(*) as total')->groupBy('plan_id')->with('plan')->get(),
        ]);
    }
}
