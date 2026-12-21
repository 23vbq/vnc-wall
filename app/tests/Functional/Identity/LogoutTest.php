<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class LogoutTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testUserSignsOut(): void
    {
        $this->client->loginUser(UserFactory::createOne());
        $this->client->request('GET', '/');

        $this->client->submitForm('Sign out');

        self::assertResponseRedirects('/login');
        $this->client->request('GET', '/');
        self::assertResponseRedirects('/login');
    }

    public function testLogoutRequiresPost(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('GET', '/logout');

        self::assertResponseStatusCodeSame(Response::HTTP_METHOD_NOT_ALLOWED);
    }

    public function testLogoutRequiresValidCsrfToken(): void
    {
        $this->client->loginUser(UserFactory::createOne());

        $this->client->request('POST', '/logout', ['_csrf_token' => 'invalid']);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }
}
