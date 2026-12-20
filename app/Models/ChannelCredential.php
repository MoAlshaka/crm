<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class ChannelCredential extends Model
{
    protected $fillable = [
        'channel_id',
        'encrypted_access_token',
        'credential_metadata',
    ];

    protected $casts = [
        'credential_metadata' => 'array',
    ];

    protected $hidden = ['encrypted_access_token'];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function getAccessToken(): ?string
    {
        if (empty($this->encrypted_access_token)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->encrypted_access_token);
        } catch (\Throwable) {
            return null;
        }
    }

    public function storeAccessToken(string $token): void
    {
        $this->encrypted_access_token = Crypt::encryptString($token);
    }
}
