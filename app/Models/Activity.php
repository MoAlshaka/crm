<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    public const TYPES = ['task', 'call', 'meeting', 'note', 'email'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];

    protected $fillable = [
        'tenant_id', 'type', 'subject', 'description', 'activityable_type', 'activityable_id',
        'due_at', 'start_at', 'end_at', 'duration_minutes', 'priority', 'status', 'outcome',
        'owner_id', 'team_id', 'created_by', 'remind_minutes_before', 'remind_at',
        'reminder_sent_at', 'completed_at',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'remind_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function activityable(): MorphTo
    {
        return $this->morphTo();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function isDone(): bool
    {
        return $this->status === 'completed';
    }

    public function isOverdue(): bool
    {
        return ! $this->isDone() && $this->due_at && $this->due_at->isPast();
    }

    public function typeLabel(): string
    {
        return __('crm.activity_types.'.$this->type);
    }

    public function auditLabel(): string
    {
        return $this->subject;
    }
}
