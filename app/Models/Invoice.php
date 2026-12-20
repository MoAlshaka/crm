<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Services\DocumentCalculator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    public const STATUSES = ['draft', 'sent', 'partial', 'paid', 'overdue', 'cancelled'];

    protected $fillable = [
        'tenant_id', 'number', 'quote_id', 'company_id', 'contact_id', 'deal_id', 'status',
        'issue_date', 'due_date', 'currency', 'subtotal', 'discount_type', 'discount_value',
        'discount_amount', 'tax_amount', 'total', 'amount_paid', 'balance', 'notes', 'terms',
        'owner_id', 'created_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('paid_at');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function recalculate(): static
    {
        app(DocumentCalculator::class)->applyToInvoice($this);

        return $this;
    }

    public function isOverdue(): bool
    {
        return $this->balance > 0
            && $this->due_date
            && $this->due_date->isPast()
            && ! in_array($this->status, ['paid', 'cancelled'], true);
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return __('crm.invoice_status.overdue');
        }

        return __('crm.invoice_status.'.$this->status);
    }

    public function auditLabel(): string
    {
        return $this->number;
    }
}
