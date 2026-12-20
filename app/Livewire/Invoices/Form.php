<?php

namespace App\Livewire\Invoices;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\DocumentCalculator;
use App\Services\DocumentNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Form extends Component
{
    public ?Invoice $invoice = null;

    public ?int $company_id = null;

    public ?int $contact_id = null;

    public ?int $deal_id = null;

    public string $status = 'draft';

    public ?string $issue_date = null;

    public ?string $due_date = null;

    public string $discount_type = 'none';

    public ?string $discount_value = '0';

    public ?string $notes = null;

    public ?string $terms = null;

    public array $items = [];

    public function mount(?Invoice $invoice = null): void
    {
        if ($invoice && $invoice->exists) {
            $this->invoice = $invoice;
            $this->fill($invoice->only([
                'company_id', 'contact_id', 'deal_id', 'status', 'discount_type', 'discount_value', 'notes', 'terms',
            ]));
            $this->issue_date = $invoice->issue_date?->format('Y-m-d');
            $this->due_date = $invoice->due_date?->format('Y-m-d');

            $this->items = $invoice->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'discount_percent' => (string) $item->discount_percent,
                'tax_rate' => (string) $item->tax_rate,
            ])->all();
        } else {
            $this->issue_date = now()->format('Y-m-d');
            $this->due_date = now()->addDays(30)->format('Y-m-d');
            $this->items = [$this->blankItem()];
        }

        if (empty($this->items)) {
            $this->items = [$this->blankItem()];
        }
    }

    protected function blankItem(): array
    {
        return [
            'id' => null,
            'product_id' => null,
            'description' => '',
            'quantity' => '1',
            'unit_price' => '0',
            'discount_percent' => '0',
            'tax_rate' => (string) (current_tenant()?->default_tax_rate ?? 14),
        ];
    }

    public function addItem(): void
    {
        $this->items[] = $this->blankItem();
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);

        if (empty($this->items)) {
            $this->items = [$this->blankItem()];
        }
    }

    public function updatedItems($value, $key): void
    {
        if (str_ends_with($key, '.product_id') && $value) {
            $index = (int) explode('.', $key)[0];
            $product = Product::query()->find($value);

            if ($product) {
                $this->items[$index]['description'] = $product->name;
                $this->items[$index]['unit_price'] = (string) $product->price;
                $this->items[$index]['tax_rate'] = (string) $product->tax_rate;
            }
        }
    }

    protected function rules(): array
    {
        return [
            'company_id' => ['nullable', 'exists:companies,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'deal_id' => ['nullable', 'exists:deals,id'],
            'status' => ['required', 'in:'.implode(',', Invoice::STATUSES)],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'discount_type' => ['required', 'in:none,percent,fixed'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function save(DocumentNumber $numbers): void
    {
        $this->validate();

        $invoice = DB::transaction(function () use ($numbers) {
            $data = [
                'company_id' => $this->company_id,
                'contact_id' => $this->contact_id,
                'deal_id' => $this->deal_id,
                'status' => $this->status,
                'issue_date' => $this->issue_date,
                'due_date' => $this->due_date ?: null,
                'discount_type' => $this->discount_type,
                'discount_value' => $this->discount_value ?: 0,
                'notes' => $this->notes,
                'terms' => $this->terms,
            ];

            if ($this->invoice) {
                $this->invoice->update($data);
                $invoice = $this->invoice;
            } else {
                $invoice = Invoice::create($data + [
                    'tenant_id' => current_tenant()->id,
                    'number' => $numbers->next(current_tenant(), 'invoice'),
                    'currency' => current_tenant()->currency,
                    'owner_id' => Auth::id(),
                    'created_by' => Auth::id(),
                ]);
            }

            $keptIds = [];

            foreach (array_values($this->items) as $index => $row) {
                $item = ! empty($row['id']) ? $invoice->items()->whereKey($row['id'])->first() : null;

                $payload = [
                    'product_id' => $row['product_id'] ?: null,
                    'description' => $row['description'],
                    'quantity' => $row['quantity'] ?: 0,
                    'unit_price' => $row['unit_price'] ?: 0,
                    'discount_percent' => $row['discount_percent'] ?: 0,
                    'tax_rate' => $row['tax_rate'] ?: 0,
                    'sort_order' => $index + 1,
                ];

                if ($item) {
                    $item->update($payload);
                } else {
                    $item = $invoice->items()->create($payload);
                }

                $keptIds[] = $item->id;
            }

            $invoice->items()->whereNotIn('id', $keptIds)->delete();
            $invoice->recalculate();

            return $invoice;
        });

        session()->flash('status', __('crm.common.saved_success'));
        $this->redirectRoute('invoices.show', ['invoice' => $invoice->id]);
    }

    public function render()
    {
        $calculator = app(DocumentCalculator::class);
        $lines = [];
        $subtotal = 0.0;
        $lineDiscounts = 0.0;
        $lineTax = 0.0;

        foreach ($this->items as $row) {
            $totals = $calculator->lineTotals($row);
            $lines[] = $totals;
            $subtotal += $totals['line_subtotal'];
            $lineDiscounts += $totals['line_discount'];
            $lineTax += $totals['line_tax'];
        }

        $discountAmount = match ($this->discount_type) {
            'percent' => round(($subtotal - $lineDiscounts) * ((float) $this->discount_value) / 100, 2),
            'fixed' => min((float) $this->discount_value, max($subtotal - $lineDiscounts, 0)),
            default => 0.0,
        };

        return view('livewire.invoices.form', [
            'companies' => Company::query()->orderBy('name')->get(),
            'contacts' => Contact::query()->orderBy('first_name')->limit(500)->get(),
            'deals' => Deal::query()->orderBy('title')->limit(500)->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'lines' => $lines,
            'previewSubtotal' => $subtotal,
            'previewDiscount' => $discountAmount + $lineDiscounts,
            'previewTax' => $lineTax,
            'previewTotal' => $subtotal - $lineDiscounts - $discountAmount + $lineTax,
        ]);
    }
}
