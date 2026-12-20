<?php

namespace App\Services;

use App\Models\DocumentSequence;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    public function next(Tenant $tenant, string $type): string
    {
        $year = (int) now()->format('Y');

        $number = DB::transaction(function () use ($tenant, $type, $year) {
            $sequence = DocumentSequence::where('tenant_id', $tenant->id)
                ->where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = DocumentSequence::create([
                    'tenant_id' => $tenant->id,
                    'type' => $type,
                    'year' => $year,
                    'last_number' => 0,
                ]);
            }

            $sequence->last_number = $sequence->last_number + 1;
            $sequence->save();

            return $sequence->last_number;
        });

        $prefix = $type === 'invoice' ? $tenant->invoice_prefix : $tenant->quote_prefix;

        return sprintf('%s-%d-%05d', $prefix, $year, $number);
    }
}
