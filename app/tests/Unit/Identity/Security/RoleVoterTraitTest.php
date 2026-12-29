<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Security;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Security\RoleVoterTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

final class RoleVoterTraitTest extends TestCase
{
    public function testUserWithOneOfTheRolesIsAccepted(): void
    {
        $token = $this->createToken(Role::Admin);
        $vote = new Vote();

        $result = $this->hasAnyRole($token, [Role::IdentityManager, Role::Admin], $vote);

        self::assertTrue($result);
        self::assertSame([], $vote->reasons);
    }

    public function testUserWithNoneOfTheRolesIsRejectedWithReason(): void
    {
        $token = $this->createToken(Role::User);
        $vote = new Vote();

        $result = $this->hasAnyRole($token, [Role::IdentityManager, Role::Admin], $vote);

        self::assertFalse($result);
        self::assertSame(['The user has none of the required roles: ROLE_IDENTITY_MANAGER, ROLE_ADMIN.'], $vote->reasons);
    }

    private function createToken(Role $role): TokenInterface
    {
        $user = new User('jan', 'jan@example.com', 'hash')->setRoles([$role]);

        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }

    /**
     * @param non-empty-list<Role> $roles
     */
    private function hasAnyRole(TokenInterface $token, array $roles, Vote $vote): bool
    {
        $voter = new class(new AccessDecisionManager([new RoleVoter()])) {
            use RoleVoterTrait {
                hasAnyRole as public;
            }
        };

        return $voter->hasAnyRole($token, $roles, $vote);
    }
}
