<?php

declare(strict_types=1);

namespace App\Identity\Service;

use Random\Randomizer;

final readonly class PasswordGenerator
{
    private const string ALPHABET = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const int LENGTH = 14;

    public function generate(): string
    {
        return new Randomizer()->getBytesFromString(self::ALPHABET, self::LENGTH);
    }
}
