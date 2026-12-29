<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Security;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Security\UserVoter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

final class UserVoterTest extends KernelTestCase
{
    private AccessDecisionManagerInterface $accessDecisionManager;

    protected function setUp(): void
    {
        $this->accessDecisionManager = self::getContainer()->get(AccessDecisionManagerInterface::class);
    }

    public function testAnonymousUserHasNoAccess(): void
    {
        $token = new NullToken();

        $granted = $this->accessDecisionManager->decide($token, [UserVoter::LIST]);

        self::assertFalse($granted);
    }

    public function testRegularUserHasNoAccess(): void
    {
        $currentUser = $this->createUser('jan', Role::User);
        $user = $this->createUser('anna', Role::User);

        $granted = $this->grantedAttributes($currentUser, $user);

        self::assertSame([], $granted);
    }

    public function testRegularUserHasNoAccessToOwnAccount(): void
    {
        $currentUser = $this->createUser('jan', Role::User);

        $granted = $this->grantedAttributes($currentUser, $currentUser);

        self::assertSame([], $granted);
    }

    public function testIdentityManagerManagesEnabledUser(): void
    {
        $currentUser = $this->createUser('jan', Role::IdentityManager);
        $user = $this->createUser('anna', Role::User);

        $granted = $this->grantedAttributes($currentUser, $user);

        self::assertSame([
            UserVoter::LIST,
            UserVoter::CREATE,
            UserVoter::VIEW,
            UserVoter::EDIT,
            UserVoter::RESET_PASSWORD,
            UserVoter::DISABLE,
            UserVoter::DELETE,
        ], $granted);
    }

    public function testIdentityManagerManagesDisabledUser(): void
    {
        $currentUser = $this->createUser('jan', Role::IdentityManager);
        $user = $this->createUser('anna', Role::User)->setEnabled(false);

        $granted = $this->grantedAttributes($currentUser, $user);

        self::assertSame([
            UserVoter::LIST,
            UserVoter::CREATE,
            UserVoter::VIEW,
            UserVoter::EDIT,
            UserVoter::ENABLE,
            UserVoter::DELETE,
        ], $granted);
    }

    public function testIdentityManagerOnlyViewsEnabledAdmin(): void
    {
        $currentUser = $this->createUser('jan', Role::IdentityManager);
        $admin = $this->createUser('anna', Role::User, Role::Admin);

        $granted = $this->grantedAttributes($currentUser, $admin);

        self::assertSame([UserVoter::LIST, UserVoter::CREATE, UserVoter::VIEW], $granted);
    }

    public function testIdentityManagerOnlyViewsDisabledAdmin(): void
    {
        $currentUser = $this->createUser('jan', Role::IdentityManager);
        $admin = $this->createUser('anna', Role::Admin)->setEnabled(false);

        $granted = $this->grantedAttributes($currentUser, $admin);

        self::assertSame([UserVoter::LIST, UserVoter::CREATE, UserVoter::VIEW], $granted);
    }

    public function testAdminManagesOtherAdmin(): void
    {
        $currentUser = $this->createUser('jan', Role::Admin);
        $admin = $this->createUser('anna', Role::Admin);

        $granted = $this->grantedAttributes($currentUser, $admin);

        self::assertSame([
            UserVoter::LIST,
            UserVoter::CREATE,
            UserVoter::VIEW,
            UserVoter::EDIT,
            UserVoter::RESET_PASSWORD,
            UserVoter::DISABLE,
            UserVoter::DELETE,
        ], $granted);
    }

    public function testAdminOnlyViewsAndEditsOwnAccount(): void
    {
        $currentUser = $this->createUser('jan', Role::Admin);

        $granted = $this->grantedAttributes($currentUser, $currentUser);

        self::assertSame([UserVoter::LIST, UserVoter::CREATE, UserVoter::VIEW, UserVoter::EDIT], $granted);
    }

    public function testIdentityManagerOnlyViewsAndEditsOwnAccount(): void
    {
        $currentUser = $this->createUser('jan', Role::IdentityManager);

        $granted = $this->grantedAttributes($currentUser, $currentUser);

        self::assertSame([UserVoter::LIST, UserVoter::CREATE, UserVoter::VIEW, UserVoter::EDIT], $granted);
    }

    private function createUser(string $username, Role ...$roles): User
    {
        $user = new User($username, $username.'@example.com', 'hash');

        return $user->setRoles(array_values($roles));
    }

    /**
     * @return list<string>
     */
    private function grantedAttributes(User $currentUser, User $user): array
    {
        $token = new UsernamePasswordToken($currentUser, 'main', $currentUser->getRoles());
        $subjects = [
            UserVoter::LIST => null,
            UserVoter::CREATE => null,
            UserVoter::VIEW => $user,
            UserVoter::EDIT => $user,
            UserVoter::RESET_PASSWORD => $user,
            UserVoter::ENABLE => $user,
            UserVoter::DISABLE => $user,
            UserVoter::DELETE => $user,
        ];

        $granted = [];
        foreach ($subjects as $attribute => $subject) {
            if ($this->accessDecisionManager->decide($token, [$attribute], $subject)) {
                $granted[] = $attribute;
            }
        }

        return $granted;
    }
}
