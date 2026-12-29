<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Enum\Role;
use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class UserListTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testRegularUserHasNoAccess(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/users');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testRegularUserDoesNotSeeUsersInMenu(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/');

        self::assertSelectorNotExists('aside a[href="/users"]');
    }

    public function testManagerSeesUsers(): void
    {
        $this->client->loginUser(UserFactory::new()->withRoles(Role::IdentityManager)->create());
        $user = UserFactory::new()->disabled()->create(['username' => 'jan', 'email' => 'jan@example.com']);

        $this->client->request('GET', '/users');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('aside a[aria-current="page"]', 'Users');
        $row = $this->client->getCrawler()->filter('tbody tr')->reduce(static fn ($row): bool => str_contains($row->text(), 'jan@example.com'));
        self::assertCount(1, $row);
        self::assertStringContainsString('Disabled', $row->text());
        self::assertSame('/users/'.$user->getId(), $row->filter('a')->attr('href'));
    }

    public function testManagerHasNoActionsForAdministrator(): void
    {
        $admin = UserFactory::new()->withRoles(Role::Admin)->create();
        $user = UserFactory::createOne();
        $this->client->loginUser(UserFactory::new()->withRoles(Role::IdentityManager)->create());

        $this->client->request('GET', '/users');

        self::assertSelectorNotExists('#user-'.$admin->getId().'-actions');
        self::assertSelectorExists('#user-'.$user->getId().'-actions');
    }

    public function testListIsPaginated(): void
    {
        $this->client->loginUser(UserFactory::new()->withRoles(Role::IdentityManager)->create());
        UserFactory::createMany(25);

        $this->client->request('GET', '/users');
        self::assertSelectorCount(25, 'tbody tr');
        $this->client->clickLink('2');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'tbody tr');
    }

    public function testPageAfterLastOneRedirectsToLastPage(): void
    {
        $this->client->loginUser(UserFactory::new()->withRoles(Role::IdentityManager)->create());

        $this->client->request('GET', '/users?search=jan&page=5');

        self::assertResponseRedirects('/users?search=jan&page=1');
    }

    public function testManagerSeesUserDetails(): void
    {
        $this->client->loginUser(UserFactory::new()->withRoles(Role::IdentityManager)->create());
        $user = UserFactory::createOne(['username' => 'jan', 'email' => 'jan@example.com']);

        $this->client->request('GET', '/users/'.$user->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'jan');
        self::assertSelectorTextContains('main dl', 'jan@example.com');
        self::assertSelectorTextSame('aside a[aria-current="page"]', 'Users');
    }

    public function testRegularUserCannotSeeUserDetails(): void
    {
        $this->client->loginUser(UserFactory::createOne());
        $user = UserFactory::createOne();

        $this->client->request('GET', '/users/'.$user->getId());

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
