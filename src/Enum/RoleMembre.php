<?php

declare(strict_types=1);

namespace App\Enum;

enum RoleMembre: string
{
    case ADMIN = 'ADMIN';
    case MEMBRE = 'MEMBRE';
    case SIGNALEMENT = 'SIGNALEMENT';
    case LECTURE = 'LECTURE';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrateur',
            self::MEMBRE => 'Membre',
            self::SIGNALEMENT => 'Lecture et signalement',
            self::LECTURE => 'Lecture seule',
        };
    }

    public function canManageMembers(): bool
    {
        return self::ADMIN === $this;
    }

    public function canEdit(): bool
    {
        return \in_array($this, [self::ADMIN, self::MEMBRE], true);
    }

    public function canReport(): bool
    {
        return self::LECTURE !== $this;
    }
}