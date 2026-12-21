<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Entity;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\UuidV7;

final class UserTest extends TestCase
{
    public function testNewUserIsEnabledRegularUser(): void
    {
        $before = new \DateTimeImmutable();

        $user = new User('jan', 'jan@example.com', 'hash');

        self::assertInstanceOf(UuidV7::class, $user->getId());
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertTrue($user->isEnabled());
        self::assertGreaterThanOrEqual($before, $user->getCreatedAt());
    }

    public function testUserIdentifierIsUsername(): void
    {
        $username = 'jan';
        $user = new User($username, 'jan@example.com', 'hash');

        $identifier = $user->getUserIdentifier();

        self::assertSame($username, $identifier);
    }

    public function testRolesAreReturnedAsRoleValues(): void
    {
        $user = new User('jan', 'jan@example.com', 'hash');

        $user->setRoles([Role::Admin, Role::User]);

        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());
    }

    public function testDuplicateRolesAreRemoved(): void
    {
        $user = new User('jan', 'jan@example.com', 'hash');

        $user->setRoles([Role::Admin, Role::User, Role::Admin]);

        self::assertSame([Role::Admin->value, Role::User->value], $user->getRoles());
    }

    public function testSerializedUserDoesNotContainPasswordHash(): void
    {
        $passwordHash = '$2y$13$secret-password-hash';
        $user = new User('jan', 'jan@example.com', $passwordHash);

        $serialized = serialize($user);

        self::assertStringNotContainsString($passwordHash, $serialized);
    }
}
