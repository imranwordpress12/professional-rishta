<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Gender;
use App\Enums\UserRole;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     * Privileged role/status/subscription fields are managed explicitly via services.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'whatsapp_number',
        'gender',
    ];

    /**
     * Sensitive fields excluded from default serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'cnic_encrypted',
        'cnic_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'gender' => Gender::class,
            'status' => AccountStatus::class,
            'password' => 'hashed',
            'deletion_requested_at' => 'datetime',
            'subscription_starts_on' => 'date',
            'subscription_expires_on' => 'date',
            'expiry_reminder_3d_sent_for' => 'date',
            'expiry_notice_sent_for' => 'date',
            'profile_completed_at' => 'datetime',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function currentPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'current_package_id');
    }

    public function packageAssignments(): HasMany
    {
        return $this->hasMany(PackageAssignment::class);
    }

    public function dashboardNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'user_id');
    }

    public function sentConnectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class, 'sender_id');
    }

    public function receivedConnectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class, 'recipient_id');
    }

    public function dailyUsageCounters(): HasMany
    {
        return $this->hasMany(DailyUsageCounter::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isMember(): bool
    {
        return $this->role === UserRole::User;
    }

    /**
     * Access ends at 12:00 AM PKT on subscription_expires_on (RULES.md §8.3).
     */
    public function hasValidSubscription(): bool
    {
        if ($this->current_package_id === null || $this->subscription_expires_on === null) {
            return false;
        }

        $todayPkt = Carbon::now('Asia/Karachi')->toDateString();

        return $todayPkt < $this->subscription_expires_on->toDateString();
    }

    public function isActiveMember(): bool
    {
        return $this->isMember()
            && $this->status === AccountStatus::Active
            && ! $this->trashed()
            && $this->hasValidSubscription();
    }

    public function isEligibleForDirectory(): bool
    {
        return $this->isActiveMember()
            && $this->profile_completed_at !== null;
    }

    public function maskedCnic(): string
    {
        if ($this->cnic_last4 === null) {
            return 'N/A';
        }

        return '*****-*******-'.substr($this->cnic_last4, -1);
    }
}
