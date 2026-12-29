<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Command;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CreateUserCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    private UserRepository $userRepository;

    protected function setUp(): void
    {
        $this->commandTester = new CommandTester((new Application(self::bootKernel()))->find('app:user:create'));
        $this->userRepository = self::getContainer()->get(UserRepository::class);
    }

    public function testCreatesEnabledUserWithoutAdditionalRoles(): void
    {
        $this->commandTester->setInputs(['password123', 'password123']);

        $exitCode = $this->commandTester->execute(['username' => 'jan', 'email' => 'jan@example.com']);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString('User "jan" created.', $this->commandTester->getDisplay());
        $user = $this->userRepository->findOneBy(['username' => 'jan']);
        self::assertInstanceOf(User::class, $user);
        self::assertSame([Role::User->value], $user->getRoles());
        self::assertTrue($user->isEnabled());
    }

    public function testCreatesDisabledAdmin(): void
    {
        $this->commandTester->setInputs(['password123', 'password123']);

        $exitCode = $this->commandTester->execute([
            'username' => 'jan',
            'email' => 'jan@example.com',
            '--role' => [Role::Admin->value],
            '--disabled' => true,
        ]);

        self::assertSame(Command::SUCCESS, $exitCode);
        $user = $this->userRepository->findOneBy(['username' => 'jan']);
        self::assertInstanceOf(User::class, $user);
        self::assertSame([Role::User->value, Role::Admin->value], $user->getRoles());
        self::assertFalse($user->isEnabled());
    }

    public function testRejectsUnknownRole(): void
    {
        $this->commandTester->setInputs(['password123', 'password123']);

        $exitCode = $this->commandTester->execute([
            'username' => 'jan',
            'email' => 'jan@example.com',
            '--role' => ['ROLE_NONEXISTENT'],
        ]);

        self::assertSame(Command::INVALID, $exitCode);
        self::assertStringContainsString('Unknown role "ROLE_NONEXISTENT"', $this->commandTester->getDisplay());
        self::assertSame(0, $this->userRepository->count());
    }

    public function testRejectsMismatchedPasswords(): void
    {
        $this->commandTester->setInputs(['password123', 'password456']);

        $exitCode = $this->commandTester->execute(['username' => 'jan', 'email' => 'jan@example.com']);

        self::assertSame(Command::INVALID, $exitCode);
        self::assertStringContainsString('Passwords do not match.', $this->commandTester->getDisplay());
        self::assertSame(0, $this->userRepository->count());
    }

    public function testRejectsTooShortPassword(): void
    {
        $this->commandTester->setInputs(['short', 'short']);

        $exitCode = $this->commandTester->execute(['username' => 'jan', 'email' => 'jan@example.com']);

        self::assertSame(Command::INVALID, $exitCode);
        self::assertStringContainsString('password: This value is too short.', $this->commandTester->getDisplay());
        self::assertSame(0, $this->userRepository->count());
    }

    public function testRejectsInvalidData(): void
    {
        $this->commandTester->setInputs(['password123', 'password123']);

        $exitCode = $this->commandTester->execute(['username' => 'jan', 'email' => 'not-an-email']);

        self::assertSame(Command::INVALID, $exitCode);
        self::assertStringContainsString('email: This value is not a valid email address.', $this->commandTester->getDisplay());
        self::assertSame(0, $this->userRepository->count());
    }
}
