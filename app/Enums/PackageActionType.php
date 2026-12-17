<?php

namespace App\Enums;

enum PackageActionType: string
{
    case ApprovalAssignment = 'approval_assignment';
    case Renewal = 'renewal';
    case PackageChange = 'package_change';

    public function label(): string
    {
        return match ($this) {
            self::ApprovalAssignment => 'Approval Assignment',
            self::Renewal => 'Renewal',
            self::PackageChange => 'Package Change',
        };
    }
}
