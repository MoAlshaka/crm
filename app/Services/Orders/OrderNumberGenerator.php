<?php

namespace App\Services\Orders;

use App\Models\DocumentSequence;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class OrderNumberGenerator
{
    public function generate(Tenant $tenant): string
    {
        $year = (int) now()->format('Y');

        $sequence = DB::transaction(function () use ($tenant, $year) {
            $row = DocumentSequence::query()
                ->where('tenant_id', $tenant->id)
                ->where('type', 'order')
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $row = DocumentSequence::query()->create([
                    'tenant_id' => $tenant->id,
                    'type' => 'order',
                    'year' => $year,
                    'last_number' => 0,
                ]);
            }

            $row->last_number = (int) $row->last_number + 1;
            $row->save();

            return (int) $row->last_number;
        });

        return sprintf('ORD-%d-%05d', $year, $sequence);
    }
}
