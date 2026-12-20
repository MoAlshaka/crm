<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\Stage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeadConverter
{
    public function convert(Lead $lead): Deal
    {
        if ($lead->isConverted()) {
            throw new \RuntimeException(__('crm.leads.already_converted'));
        }

        return DB::transaction(function () use ($lead) {
            $company = null;
            if ($lead->company_name) {
                $company = Company::create([
                    'tenant_id' => $lead->tenant_id,
                    'name' => $lead->company_name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'owner_id' => $lead->owner_id,
                    'source' => $lead->source,
                    'created_by' => Auth::id(),
                ]);
            }

            $parts = preg_split('/\s+/', trim($lead->name), 2);
            $contact = Contact::create([
                'tenant_id' => $lead->tenant_id,
                'company_id' => $company?->id,
                'first_name' => $parts[0] ?? $lead->name,
                'last_name' => $parts[1] ?? null,
                'job_title' => $lead->job_title,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'owner_id' => $lead->owner_id,
                'team_id' => $lead->team_id,
                'source' => $lead->source,
                'created_by' => Auth::id(),
            ]);

            $pipeline = Pipeline::query()->where('type', 'deal')->where('is_default', true)->first()
                ?? Pipeline::query()->where('type', 'deal')->first();

            $stage = $pipeline?->stages()->orderBy('sort_order')->first();

            $deal = Deal::create([
                'tenant_id' => $lead->tenant_id,
                'title' => $lead->company_name ?: $lead->name,
                'company_id' => $company?->id,
                'contact_id' => $contact->id,
                'lead_id' => $lead->id,
                'pipeline_id' => $pipeline?->id,
                'stage_id' => $stage?->id,
                'value' => $lead->value ?? 0,
                'currency' => current_tenant()->currency,
                'probability' => $stage?->probability ?? 10,
                'expected_close_date' => $lead->expected_close_date,
                'owner_id' => $lead->owner_id,
                'team_id' => $lead->team_id,
                'source' => $lead->source,
                'status' => 'open',
                'created_by' => Auth::id(),
            ]);

            $lead->forceFill([
                'status' => 'converted',
                'converted_company_id' => $company?->id,
                'converted_contact_id' => $contact->id,
                'converted_deal_id' => $deal->id,
                'converted_at' => now(),
            ])->save();

            return $deal;
        });
    }
}
