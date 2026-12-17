<?php

namespace App\Enums;

enum AccountStatus: string
{
    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Rejected = 'rejected';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
    case PendingDeletion = 'pending_deletion';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Pending Approval',
            self::Active => 'Active',
            self::Rejected => 'Rejected',
            self::Inactive => 'Inactive',
            self::Suspended => 'Suspended',
            self::PendingDeletion => 'Pending Deletion',
            self::Deleted => 'Deleted',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingApproval => 'bg-warning text-dark',
            self::Active => 'bg-success text-white',
            self::Rejected => 'bg-danger text-white',
            self::Inactive => 'bg-secondary text-white',
            self::Suspended => 'bg-dark text-white',
            self::PendingDeletion => 'bg-info text-dark',
            self::Deleted => 'bg-secondary-subtle text-secondary',
        };
    }
}
