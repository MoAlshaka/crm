<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    public const STATUSES = ['new', 'contacted', 'qualified', 'unqualified', 'converted'];

    protected $fillable = [
        'tenant_id', 'name', 'company_name', 'job_title', 'email', 'phone', 'source', 'status',
        'score', 'value', 'pipeline_id', 'stage_id', 'owner_id', 'team_id', 'expected_close_date',
        'lost_reason', 'notes', 'tags', 'converted_company_id', 'converted_contact_id',
        'converted_deal_id', 'converted_at', 'created_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'value' => 'decimal:2',
        'expected_close_date' => 'date',
        'converted_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function isConverted(): bool
    {
        return $this->status === 'converted';
    }

    public function auditLabel(): string
    {
        return $this->name;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name;
    }
}
