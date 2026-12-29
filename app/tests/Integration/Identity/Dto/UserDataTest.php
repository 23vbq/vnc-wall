<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Dto;

use App\Identity\Dto\UserData;
use App\Identity\Enum\Role;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UserDataTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = self::getContainer()->get(ValidatorInterface::class);
    }

    public function testIsCreatedFromUser(): void
    {
        $user = UserFactory::new()->disabled()->withRoles(Role::Admin)->create();

        $data = UserData::fromUser($user);

        self::assertSame($user->getId(), $data->id);
        self::assertSame($user->getUsername(), $data->username);
        self::assertSame($user->getEmail(), $data->email);
        self::assertSame([Role::Admin], $data->roles);
        self::assertFalse($data->enabled);
    }

    public function testNewUserWithFreeUsernameAndEmailIsValid(): void
    {
        UserFactory::createOne(['username' => 'anna', 'email' => 'anna@example.com']);
        $data = $this->createUserData(username: 'jan', email: 'jan@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(0, $violations);
    }

    public function testUnchangedUserIsValid(): void
    {
        $data = UserData::fromUser(UserFactory::createOne());

        $violations = $this->validator->validate($data);

        self::assertCount(0, $violations);
    }

    public function testNewUserWithTakenUsernameIsRejected(): void
    {
        UserFactory::createOne(['username' => 'jan']);
        $data = $this->createUserData(username: 'jan', email: 'new@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
        self::assertSame('This username is already taken.', $violations->get(0)->getMessage());
    }

    public function testExistingUserWithTakenEmailIsRejected(): void
    {
        UserFactory::createOne(['email' => 'anna@example.com']);
        $data = UserData::fromUser(UserFactory::createOne(['email' => 'jan@example.com']));
        $data->email = 'anna@example.com';

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('email', $violations->get(0)->getPropertyPath());
        self::assertSame('This email is already used.', $violations->get(0)->getMessage());
    }

    public function testBlankUsernameIsRejected(): void
    {
        $data = $this->createUserData(username: '', email: 'jan@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
    }

    public function testUsernameWithSurroundingWhitespaceIsRejected(): void
    {
        $data = $this->createUserData(username: ' jan', email: 'jan@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
        self::assertSame('The username cannot start or end with a space.', $violations->get(0)->getMessage());
    }

    public function testWhitespaceUsernameIsRejected(): void
    {
        $data = $this->createUserData(username: ' ', email: 'jan@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
    }

    public function testTooLongUsernameIsRejected(): void
    {
        $data = $this->createUserData(username: str_repeat('a', 181), email: 'jan@example.com');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('username', $violations->get(0)->getPropertyPath());
    }

    public function testInvalidEmailIsRejected(): void
    {
        $data = $this->createUserData(username: 'jan', email: 'not-an-email');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('email', $violations->get(0)->getPropertyPath());
    }

    private function createUserData(string $username, string $email): UserData
    {
        $data = new UserData();
        $data->username = $username;
        $data->email = $email;

        return $data;
    }
}
