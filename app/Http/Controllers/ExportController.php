<?php

namespace App\Http\Controllers;

use App\Exports\RecordsExport;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Product;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public const ENTITIES = ['contacts', 'companies', 'leads', 'deals', 'products'];

    public function __invoke(Request $request)
    {
        $entity = (string) $request->route('entity');

        abort_unless(in_array($entity, self::ENTITIES, true), 404);
        abort_unless(auth()->user()->can('export.execute'), 403);

        [$headings, $rows] = $this->dataset($entity, $request->boolean('template'));

        $filename = $entity.'-'.now()->format('Y-m-d').($request->boolean('template') ? '-template' : '').'.xlsx';

        return Excel::download(new RecordsExport($headings, $rows), $filename);
    }

    protected function dataset(string $entity, bool $template): array
    {
        if ($template) {
            return match ($entity) {
                'contacts' => [['first_name', 'last_name', 'email', 'phone', 'mobile', 'job_title', 'company', 'city', 'country', 'notes'], []],
                'companies' => [['name', 'industry', 'phone', 'email', 'website', 'city', 'address', 'tax_number'], []],
                'leads' => [['name', 'company_name', 'email', 'phone', 'source', 'status', 'value', 'expected_close_date'], []],
                'deals' => [['title', 'company', 'contact', 'pipeline', 'stage', 'value', 'probability', 'expected_close_date', 'status'], []],
                'products' => [['sku', 'name', 'category', 'unit', 'price', 'cost', 'tax_rate'], []],
                default => [[], []],
            };
        }

        return match ($entity) {
            'contacts' => [
                ['first_name', 'last_name', 'email', 'phone', 'mobile', 'job_title', 'company', 'city', 'country', 'owner'],
                Contact::query()->with(['company', 'owner'])->limit(5000)->get()->map(fn ($c) => [
                    $c->first_name, $c->last_name, $c->email, $c->phone, $c->mobile, $c->job_title,
                    $c->company?->name, $c->city, $c->country, $c->owner?->name,
                ])->all(),
            ],
            'companies' => [
                ['name', 'industry', 'phone', 'email', 'website', 'city', 'address', 'tax_number', 'owner'],
                Company::query()->with('owner')->limit(5000)->get()->map(fn ($c) => [
                    $c->name, $c->industry, $c->phone, $c->email, $c->website, $c->city, $c->address, $c->tax_number, $c->owner?->name,
                ])->all(),
            ],
            'leads' => [
                ['name', 'company_name', 'email', 'phone', 'source', 'status', 'value', 'expected_close_date', 'owner'],
                Lead::query()->with('owner')->limit(5000)->get()->map(fn ($l) => [
                    $l->name, $l->company_name, $l->email, $l->phone, $l->source, $l->status, $l->value,
                    $l->expected_close_date?->format('Y-m-d'), $l->owner?->name,
                ])->all(),
            ],
            'deals' => [
                ['title', 'company', 'contact', 'pipeline', 'stage', 'value', 'probability', 'expected_close_date', 'status', 'owner'],
                Deal::query()->with(['company', 'contact', 'pipeline', 'stage', 'owner'])->limit(5000)->get()->map(fn ($d) => [
                    $d->title, $d->company?->name, $d->contact?->fullName(), $d->pipeline?->name, $d->stage?->name,
                    $d->value, $d->probability, $d->expected_close_date?->format('Y-m-d'), $d->status, $d->owner?->name,
                ])->all(),
            ],
            'products' => [
                ['sku', 'name', 'category', 'unit', 'price', 'cost', 'tax_rate', 'active'],
                Product::query()->limit(5000)->get()->map(fn ($p) => [
                    $p->sku, $p->name, $p->category, $p->unit, $p->price, $p->cost, $p->tax_rate, $p->is_active ? 1 : 0,
                ])->all(),
            ],
            default => [[], []],
        };
    }
}
