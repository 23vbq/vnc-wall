<?php

declare(strict_types=1);

namespace App\Identity\Security;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Shared\Security\RoleVoterTrait;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, User|null>
 */
final class UserVoter extends Voter
{
    use RoleVoterTrait;

    public const string LIST = 'USER_LIST';
    public const string CREATE = 'USER_CREATE';
    public const string VIEW = 'USER_VIEW';
    public const string EDIT = 'USER_EDIT';
    public const string RESET_PASSWORD = 'USER_RESET_PASSWORD';
    public const string ENABLE = 'USER_ENABLE';
    public const string DISABLE = 'USER_DISABLE';
    public const string DELETE = 'USER_DELETE';

    private const array STANDALONE_ATTRIBUTES = [
        self::LIST,
        self::CREATE,
    ];

    private const array SUBJECT_ATTRIBUTES = [
        self::VIEW,
        self::EDIT,
        self::RESET_PASSWORD,
        self::ENABLE,
        self::DISABLE,
        self::DELETE,
    ];

    protected function supports(string $attribute, mixed $subject): bool
    {
        if ($subject instanceof User) {
            return \in_array($attribute, self::SUBJECT_ATTRIBUTES, true);
        }

        return null === $subject && \in_array($attribute, self::STANDALONE_ATTRIBUTES, true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $currentUser = $token->getUser();
        if (!$currentUser instanceof User) {
            $vote?->addReason('The token does not carry an application user.');

            return false;
        }

        if (!$this->hasAnyRole($token, [Role::IdentityManager], $vote)) {
            return false;
        }

        if (!$subject instanceof User || self::VIEW === $attribute) {
            return true;
        }

        if (\in_array(Role::Admin->value, $subject->getRoles(), true) && !$this->hasAnyRole($token, [Role::Admin], $vote)) {
            return false;
        }

        return match ($attribute) {
            self::EDIT => true,
            self::RESET_PASSWORD => $this->canResetPassword($subject, $currentUser, $vote),
            self::ENABLE => $this->canEnable($subject, $vote),
            self::DISABLE => $this->canDisable($subject, $currentUser, $vote),
            self::DELETE => $this->isOtherUser($subject, $currentUser, $vote),
            default => false,
        };
    }

    private function canResetPassword(User $user, User $currentUser, ?Vote $vote): bool
    {
        if (!$user->isEnabled()) {
            $vote?->addReason('The account is disabled.');

            return false;
        }

        return $this->isOtherUser($user, $currentUser, $vote);
    }

    private function canEnable(User $user, ?Vote $vote): bool
    {
        if ($user->isEnabled()) {
            $vote?->addReason('The account is already enabled.');

            return false;
        }

        return true;
    }

    private function canDisable(User $user, User $currentUser, ?Vote $vote): bool
    {
        if (!$user->isEnabled()) {
            $vote?->addReason('The account is already disabled.');

            return false;
        }

        return $this->isOtherUser($user, $currentUser, $vote);
    }

    private function isOtherUser(User $user, User $currentUser, ?Vote $vote): bool
    {
        if ($user->getId()->equals($currentUser->getId())) {
            $vote?->addReason('This action is not available on your own account.');

            return false;
        }

        return true;
    }
}
