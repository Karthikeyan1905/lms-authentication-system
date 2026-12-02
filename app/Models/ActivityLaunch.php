<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLaunch extends Model
{
    protected $fillable = [
        'activity_session_id',
        'launch_token_hash',
        'tab_proof_hash',
        'launch_expires_at',
        'expires_at',
        'activated_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'launch_expires_at' => 'datetime',
            'expires_at' => 'datetime',
            'activated_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function activitySession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class);
    }
}
