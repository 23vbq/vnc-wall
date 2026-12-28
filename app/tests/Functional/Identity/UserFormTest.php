<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use App\Identity\Repository\UserRepository;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UserFormTest extends WebTestCase
{
    private const array NEW_FRAME = ['HTTP_TURBO_FRAME' => 'user-new'];
    private const array EDIT_FRAME = ['HTTP_TURBO_FRAME' => 'user-edit'];

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $rateLimiterCache = self::getContainer()->get('cache.rate_limiter');
        self::assertInstanceOf(CacheItemPoolInterface::class, $rateLimiterCache);
        $rateLimiterCache->clear();
    }

    public function testCreatedUserSignsInWithGeneratedPassword(): void
    {
        $this->signInAs(Role::IdentityManager);
        $this->client->request('GET', '/users/new', server: self::NEW_FRAME);

        $this->client->submitForm('Create user', [
            'user[username]' => 'jan',
            'user[email]' => 'jan@example.com',
        ], serverParameters: self::NEW_FRAME);

        self::assertResponseIsSuccessful();
        $password = $this->client->getCrawler()->filter('code')->text();
        $this->client->restart();
        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', ['_username' => 'jan', '_password' => $password]);
        self::assertResponseRedirects('/');
    }

    public function testInvalidDataIsRejected(): void
    {
        $this->signInAs(Role::IdentityManager);
        UserFactory::createOne(['username' => 'jan']);
        $this->client->request('GET', '/users/new', server: self::NEW_FRAME);

        $this->client->submitForm('Create user', [
            'user[username]' => 'jan',
            'user[email]' => 'other@example.com',
        ], serverParameters: self::NEW_FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#user-new', 'This username is already taken.');
        self::assertSelectorExists('#user_username[aria-invalid="true"][aria-describedby="user_username_error1"]');
        self::assertSelectorNotExists('#user_email[aria-invalid]');
        self::assertSame(1, self::getContainer()->get(UserRepository::class)->count(['username' => 'jan']));
    }

    public function testManagerCannotGrantAdministratorRole(): void
    {
        $this->signInAs(Role::IdentityManager);

        $this->client->request('POST', '/users/new', ['user' => [
            'username' => 'jan',
            'email' => 'jan@example.com',
            'roles' => [Role::Admin->value],
        ]], server: self::NEW_FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertNull($this->findStoredUser('jan'));
    }

    public function testRegularUserCannotOpenForm(): void
    {
        $this->signInAs(Role::User);

        $this->client->request('GET', '/users/new', server: self::NEW_FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testFormOpenedOutsideModalRedirectsToList(): void
    {
        $this->signInAs(Role::IdentityManager);

        $this->client->request('GET', '/users/new');

        self::assertResponseRedirects('/users');
    }

    public function testManagerEditsUser(): void
    {
        $this->signInAs(Role::IdentityManager);
        $user = UserFactory::createOne(['username' => 'jan']);
        $referer = http_build_query(['referer' => ['route' => 'app_user_index', 'params' => ['page' => '2']]]);
        $this->client->request('GET', '/users/'.$user->getId().'/edit?'.$referer, server: self::EDIT_FRAME);

        $this->client->submitForm('Save changes', [
            'user[username]' => 'anna',
            'user[email]' => 'anna@example.com',
        ], serverParameters: self::EDIT_FRAME);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-stream[action="close_dialog"][target="modal-user-edit"]');
        self::assertSelectorExists('turbo-stream[action="refresh_frame"][target="view"][url="/users?page=2"]');
        self::assertSame('anna@example.com', $this->findStoredUser('anna')?->getEmail());
    }

    public function testUnknownRefererFallsBackToList(): void
    {
        $this->signInAs(Role::IdentityManager);
        $user = UserFactory::createOne();
        $referer = http_build_query(['referer' => ['route' => 'app_logout']]);

        $this->client->request('GET', '/users/'.$user->getId().'/edit?'.$referer);

        self::assertResponseRedirects('/users');
    }

    public function testRefererWithMissingParametersFallsBackToList(): void
    {
        $this->signInAs(Role::IdentityManager);
        $user = UserFactory::createOne();
        $referer = http_build_query(['referer' => ['route' => 'app_user_show']]);

        $this->client->request('GET', '/users/'.$user->getId().'/edit?'.$referer);

        self::assertResponseRedirects('/users');
    }

    public function testSigningInFromExpiredModalOpensList(): void
    {
        UserFactory::new()->withRoles(Role::IdentityManager)->create(['username' => 'jan']);
        $user = UserFactory::createOne();
        $this->client->request('GET', '/users/'.$user->getId().'/edit', server: self::EDIT_FRAME);
        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', ['_username' => 'jan', '_password' => UserFactory::DEFAULT_PASSWORD]);

        $this->client->request('GET', (string) $this->client->getResponse()->headers->get('Location'), server: ['HTTP_TURBO_FRAME' => 'page']);

        self::assertResponseRedirects('/users');
    }

    public function testManagerCannotEditAdministrator(): void
    {
        $this->signInAs(Role::IdentityManager);
        $admin = UserFactory::new()->withRoles(Role::Admin)->create();

        $this->client->request('GET', '/users/'.$admin->getId().'/edit', server: self::EDIT_FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    private function signInAs(Role $role): void
    {
        $this->client->loginUser(UserFactory::new()->withRoles($role)->create());
    }

    private function findStoredUser(string $username): ?User
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(UserRepository::class)->findOneBy(['username' => $username]);
    }
}
