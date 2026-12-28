<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Service;

use App\Identity\Dto\UserData;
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
        $data = new UserData();
        $data->username = 'jan';
        $data->email = 'jan@example.com';
        $data->roles = [Role::Admin];
        $data->enabled = false;

        $this->userService->create($data, 'password123');

        $stored = $this->findStoredUser('jan');
        self::assertInstanceOf(User::class, $stored);
        self::assertSame('jan@example.com', $stored->getEmail());
        self::assertSame([Role::User->value, Role::Admin->value], $stored->getRoles());
        self::assertFalse($stored->isEnabled());
        self::assertTrue($this->passwordHasher()->verify($stored->getPassword(), 'password123'));
    }

    public function testUpdatesUserFromData(): void
    {
        $user = UserFactory::createOne(['username' => 'jan', 'email' => 'jan@example.com']);
        $data = UserData::fromUser($user);
        $data->username = 'anna';
        $data->email = 'anna@example.com';
        $data->roles = [Role::IdentityManager];

        $this->userService->update($user, $data);

        self::assertNull($this->findStoredUser('jan'));
        $stored = $this->findStoredUser('anna');
        self::assertInstanceOf(User::class, $stored);
        self::assertSame('anna@example.com', $stored->getEmail());
        self::assertSame([Role::User->value, Role::IdentityManager->value], $stored->getRoles());
    }

    public function testRemovesAdditionalRoles(): void
    {
        $user = UserFactory::new()->withRoles(Role::Admin)->create(['username' => 'jan']);
        $data = UserData::fromUser($user);
        $data->roles = [];

        $this->userService->update($user, $data);

        self::assertSame([Role::User->value], $this->findStoredUser('jan')?->getRoles());
    }

    public function testEnablesUser(): void
    {
        $user = UserFactory::new()->disabled()->create(['username' => 'jan']);

        $this->userService->enable($user);

        self::assertTrue($this->findStoredUser('jan')?->isEnabled());
    }

    public function testDisablesUser(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);

        $this->userService->disable($user);

        self::assertFalse($this->findStoredUser('jan')?->isEnabled());
    }

    public function testDeletesUser(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);

        $this->userService->delete($user);

        self::assertNull($this->findStoredUser('jan'));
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
