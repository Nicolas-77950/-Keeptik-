<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeDocument: string
{
    case FACTURE = 'FACTURE';
    case TICKET = 'TICKET';
    case CARTE_GARANTIE = 'CARTE_GARANTIE';
    case NOTICE = 'NOTICE';
    case PHOTO = 'PHOTO';

    public function label(): string
    {
        return match ($this) {
            self::FACTURE => 'Facture',
            self::TICKET => 'Ticket de caisse',
            self::CARTE_GARANTIE => 'Carte de garantie',
            self::NOTICE => 'Notice',
            self::PHOTO => 'Photo',
        };
    }

    /** Preuve d'achat, donc éligible à l'OCR. */
    public function estPreuveAchat(): bool
    {
        return self::FACTURE === $this || self::TICKET === $this;
    }
}