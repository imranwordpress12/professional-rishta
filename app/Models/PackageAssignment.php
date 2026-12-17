<?php

namespace App\Models;

use App\Enums\PackageActionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageAssignment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'package_id',
        'assigned_by_admin_id',
        'action_type',
        'price_pkr_snapshot',
        'starts_on',
        'expires_on',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action_type' => PackageActionType::class,
            'price_pkr_snapshot' => 'decimal:2',
            'starts_on' => 'date',
            'expires_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function assignedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_admin_id');
    }
}
