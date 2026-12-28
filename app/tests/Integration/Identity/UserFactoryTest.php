<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Repository\UserRepository;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

final class UserFactoryTest extends KernelTestCase
{
    private UserFactory $userFactory;

    protected function setUp(): void
    {
        $this->userFactory = UserFactory::new();
    }

    public function testCreatesEnabledUserWithHashedPassword(): void
    {
        $factory = $this->userFactory;

        $user = $factory->create(['username' => 'jan']);

        $stored = self::getContainer()->get(UserRepository::class)->findOneBy(['username' => 'jan']);
        self::assertInstanceOf(User::class, $stored);
        self::assertTrue($stored->isEnabled());
        self::assertSame([Role::User->value], $stored->getRoles());
        self::assertNotSame(UserFactory::DEFAULT_PASSWORD, $user->getPassword());
        self::assertTrue($this->passwordHasher()->verify($stored->getPassword(), UserFactory::DEFAULT_PASSWORD));
    }

    public function testCreatesDisabledUser(): void
    {
        $factory = $this->userFactory->disabled();

        $user = $factory->create();

        self::assertFalse($user->isEnabled());
    }

    public function testCreatesUserWithGivenRoles(): void
    {
        $factory = $this->userFactory->withRoles(Role::Admin);

        $user = $factory->create();

        self::assertSame([Role::User->value, Role::Admin->value], $user->getRoles());
    }

    private function passwordHasher(): PasswordHasherInterface
    {
        return self::getContainer()->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(User::class);
    }
}
