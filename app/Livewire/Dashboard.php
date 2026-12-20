<?php

namespace App\Livewire;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Dashboard extends Component
{
    public string $range = 'month';

    public function render()
    {
        $user = Auth::user();
        $isSalesRep = $user->hasRole('sales');

        [$start, $end] = $this->period();

        $openDeals = Deal::query()->where('status', 'open');
        $wonDeals = Deal::query()->where('status', 'won')->whereBetween('won_at', [$start, $end]);
        $lostDeals = Deal::query()->where('status', 'lost')->whereBetween('closed_at', [$start, $end]);

        if ($isSalesRep) {
            $openDeals->where('owner_id', $user->id);
            $wonDeals->where('owner_id', $user->id);
            $lostDeals->where('owner_id', $user->id);
        }

        $wonCount = (clone $wonDeals)->count();
        $lostCount = (clone $lostDeals)->count();
        $winRate = ($wonCount + $lostCount) > 0 ? round($wonCount / ($wonCount + $lostCount) * 100, 1) : 0;

        $myActivities = Activity::query()
            ->where('owner_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress']);

        $stages = Stage::query()
            ->with('pipeline')
            ->whereHas('pipeline', fn ($q) => $q->where('type', 'deal')->where('is_active', true))
            ->withCount(['deals' => function ($query) use ($isSalesRep, $user) {
                $query->where('status', 'open');
                if ($isSalesRep) {
                    $query->where('owner_id', $user->id);
                }
            }])
            ->withSum(['deals' => function ($query) use ($isSalesRep, $user) {
                $query->where('status', 'open');
                if ($isSalesRep) {
                    $query->where('owner_id', $user->id);
                }
            }], 'value')
            ->orderBy('pipeline_id')
            ->orderBy('sort_order')
            ->get();

        $leaderboard = Deal::query()
            ->selectRaw('owner_id, count(*) as deals_count, sum(value) as won_value')
            ->where('status', 'won')
            ->whereBetween('won_at', [$start, $end])
            ->whereNotNull('owner_id')
            ->groupBy('owner_id')
            ->orderByDesc('won_value')
            ->limit(5)
            ->with('owner')
            ->get();

        $topDeals = Deal::query()
            ->where('status', 'open')
            ->when($isSalesRep, fn ($q) => $q->where('owner_id', $user->id))
            ->orderByDesc('value')
            ->limit(5)
            ->get();

        $recentActivities = Activity::query()
            ->with('owner')
            ->when($isSalesRep, fn ($q) => $q->where('owner_id', $user->id))
            ->latest()
            ->limit(6)
            ->get();

        $finance = null;
        if ($user->can('invoices.view')) {
            $finance = [
                'outstanding' => (float) Invoice::query()->whereNotIn('status', ['paid', 'cancelled'])->sum('balance'),
                'collected' => (float) Invoice::query()->whereBetween('issue_date', [$start->toDateString(), $end->toDateString()])->sum('amount_paid'),
                'due_count' => Invoice::query()->whereNotIn('status', ['paid', 'cancelled'])->whereNotNull('due_date')->whereDate('due_date', '<=', now()->addDays(7))->count(),
            ];
        }

        return view('livewire.dashboard', [
            'pipelineValue' => (float) (clone $openDeals)->sum('value'),
            'weightedValue' => (float) (clone $openDeals)->get()->sum(fn ($deal) => $deal->weightedValue()),
            'openCount' => (clone $openDeals)->count(),
            'wonValue' => (float) (clone $wonDeals)->sum('value'),
            'wonCount' => $wonCount,
            'lostCount' => $lostCount,
            'winRate' => $winRate,
            'activitiesToday' => (clone $myActivities)->whereDate('due_at', today())->count(),
            'overdueActivities' => (clone $myActivities)->whereNotNull('due_at')->where('due_at', '<', now())->count(),
            'contactsCount' => Contact::query()->count(),
            'companiesCount' => Company::query()->count(),
            'newLeads' => Lead::query()->where('status', 'new')->count(),
            'stages' => $stages,
            'leaderboard' => $leaderboard,
            'topDeals' => $topDeals,
            'recentActivities' => $recentActivities,
            'finance' => $finance,
            'isSalesRep' => $isSalesRep,
            'usersCount' => User::query()->count(),
        ]);
    }

    protected function period(): array
    {
        return match ($this->range) {
            'quarter' => [now()->startOfQuarter(), now()->endOfQuarter()],
            'year' => [now()->startOfYear(), now()->endOfYear()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }
}
