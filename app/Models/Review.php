<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_DELETED = 'deleted';

    public const STATUS_REMOVED = 'removed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reviewer_id',
        'profile_owner_id',
        'rating',
        'comment',
        'status',
        'published_at',
        'deleted_at',
        'removed_at',
        'removed_by',
        'removal_reason',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'published_at' => 'datetime',
            'deleted_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function profileOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profile_owner_id');
    }

    public function removedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by');
    }
}
