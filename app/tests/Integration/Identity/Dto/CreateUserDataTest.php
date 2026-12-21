<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Dto;

use App\Identity\Dto\CreateUserData;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CreateUserDataTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = self::getContainer()->get(ValidatorInterface::class);
    }

    public function testValidDataHasNoViolations(): void
    {
        $data = $this->createUserData();

        $violations = $this->validator->validate($data);

        self::assertCount(0, $violations);
    }

    public function testBlankUsernameIsRejected(): void
    {
        $data = $this->createUserData(username: '');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
    }

    public function testTooLongUsernameIsRejected(): void
    {
        $data = $this->createUserData(username: str_repeat('a', 181));

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
    }

    public function testInvalidEmailIsRejected(): void
    {
        $data = $this->createUserData(email: 'not-an-email');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('email', $violations->get(0)->getPropertyPath());
    }

    public function testTooShortPasswordIsRejected(): void
    {
        $data = $this->createUserData(plainPassword: 'short');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('plainPassword', $violations->get(0)->getPropertyPath());
    }

    public function testEmptyRolesAreRejected(): void
    {
        $data = new CreateUserData('jan', 'jan@example.com', 'password123', []);

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('roles', $violations->get(0)->getPropertyPath());
    }

    public function testTakenUsernameIsRejected(): void
    {
        UserFactory::createOne(['username' => 'jan']);
        $data = $this->createUserData(username: 'jan');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
        self::assertSame('This username is already taken.', $violations->get(0)->getMessage());
    }

    public function testTakenEmailIsRejected(): void
    {
        UserFactory::createOne(['email' => 'jan@example.com']);
        $data = $this->createUserData(email: 'jan@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('email', $violations->get(0)->getPropertyPath());
        self::assertSame('This email is already used.', $violations->get(0)->getMessage());
    }

    private function createUserData(
        string $username = 'jan',
        string $email = 'jan@example.com',
        string $plainPassword = 'password123',
    ): CreateUserData {
        return new CreateUserData($username, $email, $plainPassword);
    }
}
