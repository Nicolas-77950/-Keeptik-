<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeEntretien: string
{
    case ENTRETIEN = 'ENTRETIEN';
    case REPARATION = 'REPARATION';
    case SINISTRE = 'SINISTRE';

    public function label(): string
    {
        return match ($this) {
            self::ENTRETIEN => 'Entretien',
            self::REPARATION => 'Réparation',
            self::SINISTRE => 'Sinistre',
        };
    }
}