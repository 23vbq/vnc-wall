<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Form;

use App\Identity\Dto\UserData;
use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Form\UserType;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class UserTypeTest extends KernelTestCase
{
    public function testAdminCreatesAdmin(): void
    {
        $this->signIn(UserFactory::new()->withRoles(Role::Admin)->create());
        $data = new UserData();
        $form = $this->createForm($data);

        $form->submit([
            'username' => 'jan',
            'email' => 'jan@example.com',
            'roles' => [Role::IdentityManager->value, Role::Admin->value],
        ]);

        self::assertTrue($form->isValid());
        self::assertSame('jan', $data->username);
        self::assertSame('jan@example.com', $data->email);
        self::assertSame([Role::IdentityManager, Role::Admin], $data->roles);
        self::assertFalse($data->enabled);
    }

    public function testIdentityManagerCannotGrantAdminRole(): void
    {
        $this->signIn(UserFactory::new()->withRoles(Role::IdentityManager)->create());
        $form = $this->createForm(new UserData());

        $form->submit([
            'username' => 'jan',
            'email' => 'jan@example.com',
            'roles' => [Role::IdentityManager->value, Role::Admin->value],
        ]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('roles')->getErrors());
        self::assertNotContains(Role::Admin, $form->get('roles')->getConfig()->getOption('choices'));
    }

    public function testAdditionalRolesAreOptional(): void
    {
        $this->signIn(UserFactory::new()->withRoles(Role::Admin)->create());
        $data = new UserData();
        $form = $this->createForm($data);

        $form->submit(['username' => 'jan', 'email' => 'jan@example.com']);

        self::assertTrue($form->isValid());
        self::assertSame([], $data->roles);
    }

    public function testBlankFieldsAreRejected(): void
    {
        $this->signIn(UserFactory::new()->withRoles(Role::Admin)->create());
        $form = $this->createForm(new UserData());

        $form->submit([]);

        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('username')->getErrors());
        self::assertCount(1, $form->get('email')->getErrors());
    }

    public function testStatusIsNotEditableForExistingUser(): void
    {
        $this->signIn(UserFactory::new()->withRoles(Role::Admin)->create());
        $data = UserData::fromUser(UserFactory::createOne());

        $form = $this->createForm($data);

        self::assertFalse($form->has('enabled'));
        self::assertFalse($form->get('username')->isDisabled());
        self::assertFalse($form->get('roles')->isDisabled());
    }

    public function testUsernameAndRolesAreLockedOnOwnAccount(): void
    {
        $currentUser = UserFactory::new()->withRoles(Role::Admin)->create(['username' => 'jan']);
        $this->signIn($currentUser);
        $data = UserData::fromUser($currentUser);
        $form = $this->createForm($data);

        $form->submit([
            'username' => 'changed',
            'email' => 'changed@example.com',
            'roles' => [Role::IdentityManager->value],
        ]);

        self::assertTrue($form->isValid());
        self::assertSame('jan', $data->username);
        self::assertSame('changed@example.com', $data->email);
        self::assertSame([Role::Admin], $data->roles);
    }

    private function signIn(User $user): void
    {
        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());

        self::getContainer()->get(TokenStorageInterface::class)->setToken($token);
    }

    /**
     * @return FormInterface<UserData>
     */
    private function createForm(UserData $data): FormInterface
    {
        return self::getContainer()->get(FormFactoryInterface::class)->create(UserType::class, $data, ['csrf_protection' => false]);
    }
}
