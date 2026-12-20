<?php

namespace App\Livewire\Quotes;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\PriceList;
use App\Models\Product;
use App\Models\Quote;
use App\Services\DocumentCalculator;
use App\Services\DocumentNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Form extends Component
{
    public ?Quote $quote = null;

    public ?int $company_id = null;

    public ?int $contact_id = null;

    public ?int $deal_id = null;

    public ?int $price_list_id = null;

    public string $status = 'draft';

    public ?string $issue_date = null;

    public ?string $valid_until = null;

    public string $discount_type = 'none';

    public ?string $discount_value = '0';

    public ?string $notes = null;

    public ?string $terms = null;

    public array $items = [];

    public function mount(?Quote $quote = null): void
    {
        if ($quote && $quote->exists) {
            $this->quote = $quote;
            $this->fill($quote->only([
                'company_id', 'contact_id', 'deal_id', 'price_list_id', 'status',
                'discount_type', 'discount_value', 'notes', 'terms',
            ]));
            $this->issue_date = $quote->issue_date?->format('Y-m-d');
            $this->valid_until = $quote->valid_until?->format('Y-m-d');

            $this->items = $quote->items->map(fn ($item) => [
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
            $this->valid_until = now()->addDays(14)->format('Y-m-d');
            $this->price_list_id = PriceList::query()->where('is_default', true)->value('id');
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
                $price = $product->price;

                if ($this->price_list_id) {
                    $override = \App\Models\PriceListItem::query()
                        ->where('price_list_id', $this->price_list_id)
                        ->where('product_id', $product->id)
                        ->value('price');

                    if ($override !== null) {
                        $price = $override;
                    }
                }

                $this->items[$index]['description'] = $product->name;
                $this->items[$index]['unit_price'] = (string) $price;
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
            'price_list_id' => ['nullable', 'exists:price_lists,id'],
            'status' => ['required', 'in:'.implode(',', Quote::STATUSES)],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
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

        $quote = DB::transaction(function () use ($numbers) {
            $data = [
                'company_id' => $this->company_id,
                'contact_id' => $this->contact_id,
                'deal_id' => $this->deal_id,
                'price_list_id' => $this->price_list_id,
                'status' => $this->status,
                'issue_date' => $this->issue_date,
                'valid_until' => $this->valid_until ?: null,
                'discount_type' => $this->discount_type,
                'discount_value' => $this->discount_value ?: 0,
                'notes' => $this->notes,
                'terms' => $this->terms,
            ];

            if ($this->status === 'sent' && ! $this->quote?->sent_at) {
                $data['sent_at'] = now();
            }
            if ($this->status === 'accepted' && ! $this->quote?->accepted_at) {
                $data['accepted_at'] = now();
            }

            if ($this->quote) {
                $this->quote->update($data);
                $quote = $this->quote;
            } else {
                $quote = Quote::create($data + [
                    'tenant_id' => current_tenant()->id,
                    'number' => $numbers->next(current_tenant(), 'quote'),
                    'currency' => current_tenant()->currency,
                    'owner_id' => Auth::id(),
                    'created_by' => Auth::id(),
                ]);
            }

            $keptIds = [];

            foreach (array_values($this->items) as $index => $row) {
                $item = null;

                if (! empty($row['id'])) {
                    $item = $quote->items()->whereKey($row['id'])->first();
                }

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
                    $item = $quote->items()->create($payload);
                }

                $keptIds[] = $item->id;
            }

            $quote->items()->whereNotIn('id', $keptIds)->delete();
            $quote->recalculate();

            return $quote;
        });

        session()->flash('status', __('crm.common.saved_success'));
        $this->redirectRoute('quotes.edit', ['quote' => $quote->id]);
    }

    public function convertToInvoice(DocumentNumber $numbers)
    {
        abort_unless(auth()->user()->can('invoices.create'), 403);

        if (! $this->quote) {
            return;
        }

        $this->quote->refresh();
        $this->quote->recalculate();

        $invoice = DB::transaction(function () use ($numbers) {
            $invoice = Invoice::create([
                'tenant_id' => current_tenant()->id,
                'number' => $numbers->next(current_tenant(), 'invoice'),
                'quote_id' => $this->quote->id,
                'company_id' => $this->quote->company_id,
                'contact_id' => $this->quote->contact_id,
                'deal_id' => $this->quote->deal_id,
                'status' => 'draft',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(30)->toDateString(),
                'currency' => $this->quote->currency,
                'discount_type' => $this->quote->discount_type,
                'discount_value' => $this->quote->discount_value,
                'notes' => $this->quote->notes,
                'terms' => $this->quote->terms,
                'owner_id' => $this->quote->owner_id,
                'created_by' => Auth::id(),
            ]);

            foreach ($this->quote->items as $item) {
                $invoice->items()->create([
                    'product_id' => $item->product_id,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'tax_rate' => $item->tax_rate,
                    'sort_order' => $item->sort_order,
                ]);
            }

            $invoice->recalculate();

            return $invoice;
        });

        $this->dispatch('toast', message: __('crm.quotes.converted'));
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

        return view('livewire.quotes.form', [
            'companies' => Company::query()->orderBy('name')->get(),
            'contacts' => Contact::query()->orderBy('first_name')->limit(500)->get(),
            'deals' => Deal::query()->orderBy('title')->limit(500)->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'priceLists' => PriceList::query()->where('is_active', true)->get(),
            'lines' => $lines,
            'previewSubtotal' => $subtotal,
            'previewDiscount' => $discountAmount + $lineDiscounts,
            'previewTax' => $lineTax,
            'previewTotal' => $subtotal - $lineDiscounts - $discountAmount + $lineTax,
        ]);
    }
}
