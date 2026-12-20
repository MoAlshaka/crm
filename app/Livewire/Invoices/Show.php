<?php

namespace App\Livewire\Invoices;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Show extends Component
{
    public Invoice $invoice;

    public string $amount = '';

    public ?string $paid_at = null;

    public string $method = 'cash';

    public ?string $reference = null;

    public ?string $notes = null;

    public function mount(Invoice $invoice): void
    {
        $this->invoice = $invoice;
        $this->paid_at = now()->format('Y-m-d');
        $this->amount = (string) $invoice->balance;
    }

    public function addPayment(): void
    {
        abort_unless(auth()->user()->can('payments.create'), 403);

        $this->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.$this->invoice->balance],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:cash,bank_transfer,cheque,card,other'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'amount.max' => __('crm.invoices.amount_exceeds'),
        ]);

        Payment::create([
            'tenant_id' => current_tenant()->id,
            'invoice_id' => $this->invoice->id,
            'amount' => $this->amount,
            'paid_at' => $this->paid_at,
            'method' => $this->method,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'created_by' => Auth::id(),
        ]);

        $this->invoice->refresh();
        $this->invoice->recalculate();
        $this->invoice->refresh();

        $this->amount = (string) $this->invoice->balance;
        $this->reference = null;
        $this->notes = null;
        $this->dispatch('toast', message: __('crm.invoices.payment_added'));
    }

    public function deletePayment(int $id): void
    {
        abort_unless(auth()->user()->can('payments.create'), 403);

        Payment::query()->where('invoice_id', $this->invoice->id)->findOrFail($id)->delete();
        $this->invoice->refresh();
        $this->invoice->recalculate();
        $this->invoice->refresh();
        $this->amount = (string) $this->invoice->balance;
        $this->dispatch('toast', message: __('crm.common.deleted'));
    }

    public function markSent(): void
    {
        abort_unless(auth()->user()->can('invoices.edit'), 403);

        if ($this->invoice->status === 'draft') {
            $this->invoice->update(['status' => 'sent']);
            $this->invoice->recalculate();
            $this->invoice->refresh();
            $this->dispatch('toast', message: __('crm.common.saved'));
        }
    }

    public function render()
    {
        return view('livewire.invoices.show', [
            'payments' => $this->invoice->payments()->get(),
        ]);
    }
}
