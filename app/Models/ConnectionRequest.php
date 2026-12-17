<?php

namespace App\Models;

use App\Enums\ConnectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectionRequest extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sender_id',
        'recipient_id',
        'status',
        'responded_at',
        'cancelled_at',
        'admin_removed_at',
        'admin_removed_by',
        'admin_removal_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ConnectionStatus::class,
            'responded_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'admin_removed_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function adminRemovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_removed_by');
    }

    public function otherParty(User $viewer): ?User
    {
        if ($this->sender_id === $viewer->id) {
            return $this->recipient;
        }

        if ($this->recipient_id === $viewer->id) {
            return $this->sender;
        }

        return null;
    }
}
