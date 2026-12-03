<?php

declare(strict_types=1);

namespace App\Enum;

enum SubscriptionPlan: string
{
    case FREE = 'FREE';
    case PREMIUM_FOYER = 'PREMIUM_FOYER';
    case PRO_FLEET = 'PRO_FLEET';

    public function label(): string
    {
        return match ($this) {
            self::FREE => 'Gratuit',
            self::PREMIUM_FOYER => 'Premium Foyer',
            self::PRO_FLEET => 'Pro Parc',
        };
    }

    /**
     * Prix mensuel en centimes (par compte, ou par logement pour PRO_FLEET).
     */
    public function monthlyPriceCents(): int
    {
        return match ($this) {
            self::FREE => 0,
            self::PREMIUM_FOYER => 399,
            self::PRO_FLEET => 150,
        };
    }

    public function isBilledPerProperty(): bool
    {
        return self::PRO_FLEET === $this;
    }

    public function isCompatibleWith(AccountType $type): bool
    {
        return match ($type) {
            AccountType::B2C => \in_array($this, [self::FREE, self::PREMIUM_FOYER], true),
            AccountType::B2B => self::PRO_FLEET === $this,
        };
    }
}