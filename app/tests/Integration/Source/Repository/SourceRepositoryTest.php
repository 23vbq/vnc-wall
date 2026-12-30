<?php

declare(strict_types=1);

namespace App\Tests\Integration\Source\Repository;

use App\Source\Entity\VncSource;
use App\Source\Repository\SourceRepository;
use App\Tests\Factory\VncSourceFactory;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SourceRepositoryTest extends KernelTestCase
{
    private SourceRepository $sourceRepository;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->sourceRepository = self::getContainer()->get(SourceRepository::class);
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testStoredSourceIsReadAsVncSource(): void
    {
        $source = VncSourceFactory::new()->disabled()->create(['name' => 'Lobby TV', 'host' => 'lobby-tv', 'port' => 5901]);

        $this->entityManager->clear();
        $stored = $this->sourceRepository->find($source->getId());

        self::assertInstanceOf(VncSource::class, $stored);
        self::assertSame('Lobby TV', $stored->getName());
        self::assertSame('lobby-tv', $stored->getHost());
        self::assertSame(5901, $stored->getPort());
        self::assertFalse($stored->isEnabled());
    }

    public function testTypeIsStoredAsText(): void
    {
        $source = VncSourceFactory::createOne();

        $type = self::getContainer()->get(Connection::class)->fetchOne('SELECT type FROM source WHERE id = ?', [$source->getId()->toRfc4122()]);

        self::assertSame('vnc', $type);
    }

    public function testNameIsUnique(): void
    {
        VncSourceFactory::createOne(['name' => 'Lobby TV']);
        $this->expectException(UniqueConstraintViolationException::class);

        VncSourceFactory::createOne(['name' => 'Lobby TV']);
    }
}
