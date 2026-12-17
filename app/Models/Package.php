<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    /**
     * Note: slug and display_order are fixed in V1 (RULES.md §8.1).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'features',
        'image_path',
        'price_pkr',
        'daily_profile_view_limit',
        'daily_request_limit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'features' => 'array',
            'price_pkr' => 'decimal:2',
            'daily_profile_view_limit' => 'integer',
            'daily_request_limit' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PackageAssignment::class);
    }
}
