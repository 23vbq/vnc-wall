<?php

declare(strict_types=1);

namespace App\Identity\Enum;

enum Role: string
{
    case User = 'ROLE_USER';
    case IdentityManager = 'ROLE_IDENTITY_MANAGER';
    case Admin = 'ROLE_ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::User => 'User',
            self::IdentityManager => 'Identity Manager',
            self::Admin => 'Administrator',
        };
    }
}
