<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeGarantie: string
{
    case LEGALE = 'LEGALE';
    case COMMERCIALE = 'COMMERCIALE';
    case EXTENSION = 'EXTENSION';
    case ASSURANCE = 'ASSURANCE';

    public function label(): string
    {
        return match ($this) {
            self::LEGALE => 'Garantie légale',
            self::COMMERCIALE => 'Garantie commerciale',
            self::EXTENSION => 'Extension de garantie',
            self::ASSURANCE => 'Assurance',
        };
    }
}