<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Service;

use App\Identity\Service\PasswordGenerator;
use PHPUnit\Framework\TestCase;

final class PasswordGeneratorTest extends TestCase
{
    public function testGeneratesPasswordWithoutAmbiguousCharacters(): void
    {
        $generator = new PasswordGenerator();

        $password = $generator->generate();

        self::assertMatchesRegularExpression('/^[a-km-zA-HJ-NP-Z2-9]{14}$/', $password);
    }

    public function testGeneratesDifferentPasswords(): void
    {
        $generator = new PasswordGenerator();

        $passwords = [$generator->generate(), $generator->generate()];

        self::assertNotSame($passwords[0], $passwords[1]);
    }
}
