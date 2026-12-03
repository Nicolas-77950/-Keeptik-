<?php

declare(strict_types=1);

namespace App\Enum;

enum AccountType: string
{
    case B2C = 'B2C';
    case B2B = 'B2B';

    public function label(): string
    {
        return match ($this) {
            self::B2C => 'Particulier',
            self::B2B => 'Professionnel',
        };
    }
}