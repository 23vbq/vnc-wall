<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Repository;

use App\Identity\Entity\User;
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

    public function testListsNewestUsersFirst(): void
    {
        UserFactory::new()->createdAt(new \DateTimeImmutable('2026-02-01'))->create(['username' => 'middle']);
        UserFactory::new()->createdAt(new \DateTimeImmutable('2026-01-01'))->create(['username' => 'oldest']);
        UserFactory::new()->createdAt(new \DateTimeImmutable('2026-03-01'))->create(['username' => 'newest']);

        $users = $this->userRepository->createListQueryBuilder()->getQuery()->getResult();

        self::assertSame(['newest', 'middle', 'oldest'], $this->usernames($users));
    }

    public function testListsUsersCreatedAtTheSameTimeById(): void
    {
        $createdAt = new \DateTimeImmutable('2026-01-01');
        UserFactory::new()->createdAt($createdAt)->create(['username' => 'first']);
        UserFactory::new()->createdAt($createdAt)->create(['username' => 'second']);

        $users = $this->userRepository->createListQueryBuilder()->getQuery()->getResult();

        self::assertSame(['second', 'first'], $this->usernames($users));
    }

    /**
     * @param array<User> $users
     *
     * @return list<string>
     */
    private function usernames(array $users): array
    {
        return array_values(array_map(static fn (User $user): string => $user->getUsername(), $users));
    }
}
