<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** In-app notification history (table "notifications"). */
class AppNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id', 'event', 'title', 'body', 'entity_type', 'entity_id', 'data',
        'push_sent_at', 'email_sent_at', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'push_sent_at' => 'datetime',
            'email_sent_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
