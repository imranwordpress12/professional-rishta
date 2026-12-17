<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyUsageCounter extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'pkt_date',
        'quota_cycle',
        'profile_views_used',
        'requests_sent_used',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pkt_date' => 'date',
            'quota_cycle' => 'integer',
            'profile_views_used' => 'integer',
            'requests_sent_used' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
