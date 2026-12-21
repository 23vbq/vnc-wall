<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Service;

use App\Identity\Dto\CreateUserData;
use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Repository\UserRepository;
use App\Identity\Service\UserService;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

final class UserServiceTest extends KernelTestCase
{
    private UserService $userService;

    protected function setUp(): void
    {
        $this->userService = self::getContainer()->get(UserService::class);
    }

    public function testCreatesUserFromData(): void
    {
        $data = new CreateUserData('jan', 'jan@example.com', 'password123', [Role::Admin], false);

        $this->userService->create($data);

        $stored = $this->findStoredUser('jan');
        self::assertInstanceOf(User::class, $stored);
        self::assertSame('jan@example.com', $stored->getEmail());
        self::assertSame([Role::Admin->value], $stored->getRoles());
        self::assertFalse($stored->isEnabled());
        self::assertTrue($this->passwordHasher()->verify($stored->getPassword(), 'password123'));
    }

    public function testChangesPassword(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);

        $this->userService->changePassword($user, 'new-password');

        $stored = $this->findStoredUser('jan');
        self::assertInstanceOf(User::class, $stored);
        self::assertTrue($this->passwordHasher()->verify($stored->getPassword(), 'new-password'));
        self::assertFalse($this->passwordHasher()->verify($stored->getPassword(), UserFactory::DEFAULT_PASSWORD));
    }

    private function findStoredUser(string $username): ?User
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(UserRepository::class)->findOneBy(['username' => $username]);
    }

    private function passwordHasher(): PasswordHasherInterface
    {
        return self::getContainer()->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(User::class);
    }
}
