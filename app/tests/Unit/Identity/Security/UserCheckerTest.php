<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Security;

use App\Identity\Entity\User;
use App\Identity\Security\UserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserCheckerTest extends TestCase
{
    private UserChecker $userChecker;

    protected function setUp(): void
    {
        $this->userChecker = new UserChecker();
    }

    public function testDisabledUserIsRejectedWithBadCredentials(): void
    {
        $user = (new User('jan', 'jan@example.com', 'hash'))->setEnabled(false);
        $this->expectException(BadCredentialsException::class);

        $this->userChecker->checkPostAuth($user);
    }

    public function testEnabledUserIsAccepted(): void
    {
        $user = new User('jan', 'jan@example.com', 'hash');
        $this->expectNotToPerformAssertions();

        $this->userChecker->checkPostAuth($user);
    }

    public function testOtherUserTypesAreIgnored(): void
    {
        $user = new InMemoryUser('jan', 'hash', enabled: false);
        $this->expectNotToPerformAssertions();

        $this->userChecker->checkPostAuth($user);
    }

    public function testDisabledUserPassesPreAuthCheck(): void
    {
        $user = (new User('jan', 'jan@example.com', 'hash'))->setEnabled(false);
        $this->expectNotToPerformAssertions();

        $this->userChecker->checkPreAuth($user);
    }
}
