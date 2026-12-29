<?php

declare(strict_types=1);

namespace App\Identity\Security;

use App\Identity\Enum\Role;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

trait RoleVoterTrait
{
    public function __construct(
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {
    }

    /**
     * @param non-empty-list<Role> $roles
     */
    private function hasAnyRole(TokenInterface $token, array $roles, ?Vote $vote = null): bool
    {
        foreach ($roles as $role) {
            if ($this->accessDecisionManager->decide($token, [$role->value])) {
                return true;
            }
        }

        $vote?->addReason(\sprintf(
            'The user has none of the required roles: %s.',
            implode(', ', array_map(static fn (Role $role): string => $role->value, $roles)),
        ));

        return false;
    }
}
