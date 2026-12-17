<?php

namespace App\Enums;

enum ConnectionStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case AdminRemoved = 'admin_removed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::AdminRemoved => 'Admin Removed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-warning text-dark',
            self::Accepted => 'bg-success text-white',
            self::Rejected => 'bg-danger text-white',
            self::Cancelled => 'bg-secondary text-white',
            self::AdminRemoved => 'bg-dark text-white',
        };
    }
}
