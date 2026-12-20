<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends Model
{
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'company_id', 'first_name', 'last_name', 'job_title', 'email', 'phone',
        'mobile', 'whatsapp', 'linkedin', 'address', 'city', 'country', 'birthdate', 'source',
        'status', 'owner_id', 'team_id', 'notes', 'tags', 'do_not_email', 'created_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'do_not_email' => 'boolean',
        'birthdate' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'activityable_id')
            ->where('activityable_type', 'contact');
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function auditLabel(): string
    {
        return $this->fullName();
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->fullName();
    }
}
