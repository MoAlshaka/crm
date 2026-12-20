<?php

namespace App\Livewire\Settings;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

class ImportExport extends Component
{
    use WithFileUploads;

    public string $entity = 'contacts';

    public $file = null;

    public array $result = [];

    public function import(): void
    {
        abort_unless(auth()->user()->can('import.execute'), 403);

        $this->validate([
            'entity' => ['required', 'in:contacts,companies,leads,products'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $rows = Excel::toArray(new \App\Imports\SheetImport, $this->file)[0] ?? [];

        $created = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $row = $this->normalize($row);

            try {
                $ok = match ($this->entity) {
                    'contacts' => $this->importContact($row),
                    'companies' => $this->importCompany($row),
                    'leads' => $this->importLead($row),
                    'products' => $this->importProduct($row),
                };
            } catch (\Throwable $e) {
                $ok = false;
            }

            $ok ? $created++ : $skipped++;
        }

        $this->result = ['created' => $created, 'skipped' => $skipped];
        $this->file = null;
        $this->dispatch('toast', message: __('crm.settings.import_result', ['created' => $created, 'skipped' => $skipped]));
    }

    protected function normalize(array $row): array
    {
        $map = [
            'الاسم الأول' => 'first_name', 'اسم العائلة' => 'last_name', 'الاسم' => 'name',
            'الشركة' => 'company', 'البريد الإلكتروني' => 'email', 'البريد' => 'email',
            'الهاتف' => 'phone', 'الموبايل' => 'mobile', 'المسمى الوظيفي' => 'job_title',
            'المدينة' => 'city', 'الدولة' => 'country', 'ملاحظات' => 'notes',
            'القطاع' => 'industry', 'الموقع الإلكتروني' => 'website', 'العنوان' => 'address',
            'الرقم الضريبي' => 'tax_number', 'المصدر' => 'source', 'الحالة' => 'status',
            'القيمة' => 'value', 'الكود' => 'sku', 'الفئة' => 'category', 'الوحدة' => 'unit',
            'السعر' => 'price', 'التكلفة' => 'cost', 'الضريبة' => 'tax_rate',
        ];

        $normalized = [];
        foreach ($row as $key => $value) {
            $key = trim((string) $key);
            $key = $map[$key] ?? $key;
            $normalized[$key] = is_string($value) ? trim($value) : $value;
        }

        return array_filter($normalized, fn ($value) => $value !== null && $value !== '');
    }

    protected function importContact(array $row): bool
    {
        if (empty($row['first_name']) && empty($row['name'])) {
            return false;
        }

        $companyId = null;
        if (! empty($row['company'])) {
            $companyId = Company::query()->firstOrCreate(
                ['name' => $row['company']],
                ['tenant_id' => current_tenant()->id, 'owner_id' => Auth::id(), 'created_by' => Auth::id()]
            )->id;
        }

        $name = $row['first_name'] ?? $row['name'];

        Contact::create([
            'tenant_id' => current_tenant()->id,
            'company_id' => $companyId,
            'first_name' => $name,
            'last_name' => $row['last_name'] ?? null,
            'email' => $row['email'] ?? null,
            'phone' => $row['phone'] ?? null,
            'mobile' => $row['mobile'] ?? null,
            'job_title' => $row['job_title'] ?? null,
            'city' => $row['city'] ?? null,
            'country' => $row['country'] ?? null,
            'notes' => $row['notes'] ?? null,
            'owner_id' => Auth::id(),
            'created_by' => Auth::id(),
        ]);

        return true;
    }

    protected function importCompany(array $row): bool
    {
        if (empty($row['name'])) {
            return false;
        }

        Company::create([
            'tenant_id' => current_tenant()->id,
            'name' => $row['name'],
            'industry' => $row['industry'] ?? null,
            'phone' => $row['phone'] ?? null,
            'email' => $row['email'] ?? null,
            'website' => $row['website'] ?? null,
            'city' => $row['city'] ?? null,
            'address' => $row['address'] ?? null,
            'tax_number' => $row['tax_number'] ?? null,
            'owner_id' => Auth::id(),
            'created_by' => Auth::id(),
        ]);

        return true;
    }

    protected function importLead(array $row): bool
    {
        if (empty($row['name'])) {
            return false;
        }

        Lead::create([
            'tenant_id' => current_tenant()->id,
            'name' => $row['name'],
            'company_name' => $row['company_name'] ?? $row['company'] ?? null,
            'email' => $row['email'] ?? null,
            'phone' => $row['phone'] ?? null,
            'source' => $row['source'] ?? null,
            'status' => in_array($row['status'] ?? 'new', Lead::STATUSES, true) ? $row['status'] : 'new',
            'value' => is_numeric($row['value'] ?? null) ? $row['value'] : 0,
            'owner_id' => Auth::id(),
            'created_by' => Auth::id(),
        ]);

        return true;
    }

    protected function importProduct(array $row): bool
    {
        if (empty($row['name'])) {
            return false;
        }

        Product::create([
            'tenant_id' => current_tenant()->id,
            'sku' => $row['sku'] ?? null,
            'name' => $row['name'],
            'category' => $row['category'] ?? null,
            'unit' => $row['unit'] ?? 'قطعة',
            'price' => is_numeric($row['price'] ?? null) ? $row['price'] : 0,
            'cost' => is_numeric($row['cost'] ?? null) ? $row['cost'] : 0,
            'tax_rate' => is_numeric($row['tax_rate'] ?? null) ? $row['tax_rate'] : (current_tenant()?->default_tax_rate ?? 14),
        ]);

        return true;
    }

    public function render()
    {
        return view('livewire.settings.import-export');
    }
}
