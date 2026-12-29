<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Repository\UserRepository;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final class UserActionTest extends WebTestCase
{
    private const array FRAME = ['HTTP_TURBO_FRAME' => 'user-action'];

    private KernelBrowser $client;
    private User $manager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->manager = UserFactory::new()->withRoles(Role::IdentityManager)->create();
        $this->client->loginUser($this->manager);
    }

    public function testManagerResetsPassword(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);
        $this->client->request('GET', $this->path($user, 'reset-password'), server: self::FRAME);

        $this->client->submitForm('Reset password', serverParameters: self::FRAME);

        self::assertResponseIsSuccessful();
        $password = $this->client->getCrawler()->filter('code')->text();
        $hasher = self::getContainer()->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(User::class);
        self::assertTrue($hasher->verify((string) $this->findStoredUser('jan')?->getPassword(), $password));
    }

    public function testManagerDisablesUser(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);
        $this->client->request('GET', $this->path($user, 'disable'), server: self::FRAME);

        $this->client->submitForm('Disable user', serverParameters: self::FRAME);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-stream[action="refresh_frame"][target="view"][url="/users"]');
        self::assertSelectorTextContains('#user-action', 'jan can no longer sign in.');
        self::assertFalse($this->findStoredUser('jan')?->isEnabled());
    }

    public function testManagerEnablesUser(): void
    {
        $user = UserFactory::new()->disabled()->create(['username' => 'jan']);
        $this->client->request('GET', $this->path($user, 'enable'), server: self::FRAME);

        $this->client->submitForm('Enable user', serverParameters: self::FRAME);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->findStoredUser('jan')?->isEnabled());
    }

    public function testManagerDeletesUser(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);
        $this->client->request('GET', $this->path($user, 'delete'), server: self::FRAME);

        $this->client->submitForm('Delete user', ['delete_confirmation[confirmation]' => 'jan'], serverParameters: self::FRAME);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-stream[action="refresh_frame"][target="view"][url="/users"]');
        self::assertNull($this->findStoredUser('jan'));
    }

    public function testDeletingRequiresTypingUsername(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);
        $this->client->request('GET', $this->path($user, 'delete'), server: self::FRAME);

        $this->client->submitForm('Delete user', ['delete_confirmation[confirmation]' => 'anna'], serverParameters: self::FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#user-action', 'The value does not match.');
        self::assertInstanceOf(User::class, $this->findStoredUser('jan'));
    }

    public function testDeletingFromDetailsReturnsToList(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);
        $referer = http_build_query(['referer' => ['route' => 'app_user_show', 'params' => ['id' => (string) $user->getId()]]]);
        $this->client->request('GET', $this->path($user, 'delete').'?'.$referer, server: self::FRAME);

        $this->client->submitForm('Delete user', ['delete_confirmation[confirmation]' => 'jan'], serverParameters: self::FRAME);

        self::assertSelectorExists('turbo-stream[action="refresh_frame"][target="page"][url="/users"]');
        self::assertNull($this->findStoredUser('jan'));
    }

    public function testActionRequiresValidCsrfToken(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);

        $this->client->request('POST', $this->path($user, 'disable'), ['confirmation' => ['_token' => 'invalid']], server: self::FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#user-action', 'Security token expired. Close the dialog and try again.');
        self::assertTrue($this->findStoredUser('jan')?->isEnabled());
    }

    public function testActionRequiresConfirmation(): void
    {
        $user = UserFactory::createOne(['username' => 'jan']);

        $this->client->request('GET', $this->path($user, 'delete'), server: self::FRAME);

        self::assertResponseIsSuccessful();
        self::assertInstanceOf(User::class, $this->findStoredUser('jan'));
    }

    public function testActionOpenedOutsideModalRedirectsToList(): void
    {
        $user = UserFactory::createOne();

        $this->client->request('GET', $this->path($user, 'disable'));

        self::assertResponseRedirects('/users');
    }

    public function testManagerCannotDeleteAdministrator(): void
    {
        $admin = UserFactory::new()->withRoles(Role::Admin)->create();

        $this->client->request('GET', $this->path($admin, 'delete'), server: self::FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testManagerCannotDisableOwnAccount(): void
    {
        $path = $this->path($this->manager, 'disable');

        $this->client->request('GET', $path, server: self::FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    private function path(User $user, string $action): string
    {
        return '/users/'.$user->getId().'/'.$action;
    }

    private function findStoredUser(string $username): ?User
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(UserRepository::class)->findOneBy(['username' => $username]);
    }
}
