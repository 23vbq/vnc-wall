<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Repository;

use App\Identity\Repository\UserRepository;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserRepositoryTest extends KernelTestCase
{
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        $this->userRepository = self::getContainer()->get(UserRepository::class);
    }

    public function testUpgradedPasswordHashIsStored(): void
    {
        $user = UserFactory::createOne();
        $newHash = '$2y$13$upgraded-password-hash';

        $this->userRepository->upgradePassword($user, $newHash);

        self::getContainer()->get(EntityManagerInterface::class)->clear();
        self::assertSame($newHash, $this->userRepository->find($user->getId())?->getPassword());
    }

    public function testOtherUserTypesAreNotSupported(): void
    {
        $user = new InMemoryUser('jan', 'hash');
        $this->expectException(UnsupportedUserException::class);

        $this->userRepository->upgradePassword($user, 'new-hash');
    }
}
