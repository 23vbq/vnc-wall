<?php

declare(strict_types=1);

namespace App\Tests\Unit\Source\Entity;

use App\Source\Entity\VncSource;
use App\Source\Enum\SourceType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\UuidV7;

final class VncSourceTest extends TestCase
{
    public function testNewSourceIsEnabledVncSource(): void
    {
        $before = new \DateTimeImmutable();

        $source = new VncSource('Lobby TV', '10.0.0.15', 5901);

        self::assertInstanceOf(UuidV7::class, $source->getId());
        self::assertSame(SourceType::Vnc, $source->getType());
        self::assertSame('Lobby TV', $source->getName());
        self::assertSame('10.0.0.15', $source->getHost());
        self::assertSame(5901, $source->getPort());
        self::assertTrue($source->isEnabled());
        self::assertGreaterThanOrEqual($before, $source->getCreatedAt());
    }

    public function testDefaultPortIsVncPort(): void
    {
        $host = '10.0.0.15';

        $source = new VncSource('Lobby TV', $host);

        self::assertSame(5900, $source->getPort());
    }
}
