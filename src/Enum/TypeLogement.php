<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeLogement: string
{
    case RESIDENCE = 'RESIDENCE';
    case LOCATIF = 'LOCATIF';
    case AUTRE = 'AUTRE';

    public function label(): string
    {
        return match ($this) {
            self::RESIDENCE => 'Résidence',
            self::LOCATIF => 'Bien locatif',
            self::AUTRE => 'Autre lieu',
        };
    }
}