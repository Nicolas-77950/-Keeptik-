<?php

declare(strict_types=1);

namespace App\Enum;

enum CategorieBien: string
{
    case GROS_ELECTROMENAGER = 'GROS_ELECTROMENAGER';
    case PETIT_ELECTROMENAGER = 'PETIT_ELECTROMENAGER';
    case ELECTRONIQUE = 'ELECTRONIQUE';
    case OUTILLAGE = 'OUTILLAGE';
    case MOBILIER = 'MOBILIER';
    case AUTRE = 'AUTRE';

    public function label(): string
    {
        return match ($this) {
            self::GROS_ELECTROMENAGER => 'Gros électroménager',
            self::PETIT_ELECTROMENAGER => 'Petit électroménager',
            self::ELECTRONIQUE => 'Électronique',
            self::OUTILLAGE => 'Outillage',
            self::MOBILIER => 'Mobilier',
            self::AUTRE => 'Autre',
        };
    }
}