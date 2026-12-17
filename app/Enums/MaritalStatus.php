<?php

namespace App\Enums;

enum MaritalStatus: string
{
    case FirstMarriage = 'first_marriage';
    case SecondMarriage = 'second_marriage';
    case Divorced = 'divorced';
    case Widowed = 'widowed';

    public function label(): string
    {
        return match ($this) {
            self::FirstMarriage => 'First Marriage',
            self::SecondMarriage => 'Second Marriage',
            self::Divorced => 'Divorced',
            self::Widowed => 'Widowed',
        };
    }
}
