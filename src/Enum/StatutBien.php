<?php

declare(strict_types=1);

namespace App\Enum;

enum StatutBien: string
{
    case ACTIF = 'ACTIF';
    case EN_PANNE = 'EN_PANNE';
    case REPARE = 'REPARE';
    case REVENDU = 'REVENDU';
    case RECYCLE = 'RECYCLE';

    public function label(): string
    {
        return match ($this) {
            self::ACTIF => 'Actif',
            self::EN_PANNE => 'En panne',
            self::REPARE => 'Réparé',
            self::REVENDU => 'Revendu',
            self::RECYCLE => 'Recyclé',
        };
    }

    /** Le bien est-il encore en possession du foyer ? */
    public function estDetenu(): bool
    {
        return match ($this) {
            self::ACTIF, self::EN_PANNE, self::REPARE => true,
            self::REVENDU, self::RECYCLE => false,
        };
    }
}