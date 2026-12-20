<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deal extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'title', 'company_id', 'contact_id', 'lead_id', 'pipeline_id', 'stage_id',
        'value', 'currency', 'probability', 'expected_close_date', 'owner_id', 'team_id', 'source',
        'status', 'lost_reason', 'won_at', 'closed_at', 'sort_order', 'description', 'tags', 'created_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'value' => 'decimal:2',
        'expected_close_date' => 'date',
        'won_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'activityable_id')
            ->where('activityable_type', 'deal');
    }

    public function weightedValue(): float
    {
        return round((float) $this->value * ((int) $this->probability / 100), 2);
    }

    public function auditLabel(): string
    {
        return $this->title;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->title;
    }
}
