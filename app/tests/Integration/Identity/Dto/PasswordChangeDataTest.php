<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Dto;

use App\Identity\Dto\PasswordChangeData;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PasswordChangeDataTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $user = UserFactory::createOne();
        self::getContainer()->get(TokenStorageInterface::class)->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        $this->validator = self::getContainer()->get(ValidatorInterface::class);
    }

    public function testShortestAllowedPasswordIsValid(): void
    {
        $data = $this->createPasswordChangeData(newPassword: str_repeat('a', 8));

        $violations = $this->validator->validate($data);

        self::assertCount(0, $violations);
    }

    public function testLongestAllowedPasswordIsValid(): void
    {
        $data = $this->createPasswordChangeData(newPassword: str_repeat('a', 4096));

        $violations = $this->validator->validate($data);

        self::assertCount(0, $violations);
    }

    public function testIncorrectCurrentPasswordIsRejected(): void
    {
        $data = $this->createPasswordChangeData(newPassword: 'new-password', currentPassword: 'incorrect');

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('currentPassword', $violations->get(0)->getPropertyPath());
        self::assertSame('The current password is incorrect.', $violations->get(0)->getMessage());
    }

    public function testBlankPasswordIsRejected(): void
    {
        $data = $this->createPasswordChangeData(newPassword: null);

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('newPassword', $violations->get(0)->getPropertyPath());
        self::assertSame('This value should not be blank.', $violations->get(0)->getMessage());
    }

    public function testTooShortPasswordIsRejected(): void
    {
        $data = $this->createPasswordChangeData(newPassword: str_repeat('a', 7));

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('newPassword', $violations->get(0)->getPropertyPath());
        self::assertStringContainsString('too short', (string) $violations->get(0)->getMessage());
    }

    public function testTooLongPasswordIsRejected(): void
    {
        $data = $this->createPasswordChangeData(newPassword: str_repeat('a', 4097));

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('newPassword', $violations->get(0)->getPropertyPath());
        self::assertStringContainsString('too long', (string) $violations->get(0)->getMessage());
    }

    public function testPasswordSameAsCurrentIsRejected(): void
    {
        $data = $this->createPasswordChangeData(newPassword: UserFactory::DEFAULT_PASSWORD);

        $violations = $this->validator->validate($data);

        self::assertCount(1, $violations);
        self::assertSame('newPassword', $violations->get(0)->getPropertyPath());
        self::assertSame('The new password must differ from the current one.', $violations->get(0)->getMessage());
    }

    private function createPasswordChangeData(?string $newPassword, string $currentPassword = UserFactory::DEFAULT_PASSWORD): PasswordChangeData
    {
        $data = new PasswordChangeData();
        $data->currentPassword = $currentPassword;
        $data->newPassword = $newPassword;

        return $data;
    }
}
