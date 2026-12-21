<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Factory\UserFactory;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LoginTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $rateLimiterCache = self::getContainer()->get('cache.rate_limiter');
        self::assertInstanceOf(CacheItemPoolInterface::class, $rateLimiterCache);
        $rateLimiterCache->clear();
    }

    public function testUserSignsInWithValidCredentials(): void
    {
        UserFactory::createOne(['username' => 'jan']);

        $this->signIn('jan', UserFactory::DEFAULT_PASSWORD);

        self::assertResponseRedirects('/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('p', 'Signed in as jan');
    }

    public function testWrongPasswordIsRejected(): void
    {
        UserFactory::createOne(['username' => 'jan']);

        $this->signIn('jan', 'wrong-password');

        $this->assertLoginFailed();
    }

    public function testUnknownUsernameIsRejected(): void
    {
        UserFactory::createOne(['username' => 'jan']);

        $this->signIn('unknown', UserFactory::DEFAULT_PASSWORD);

        $this->assertLoginFailed();
    }

    public function testDisabledUserIsRejectedWithValidCredentials(): void
    {
        UserFactory::new()->disabled()->create(['username' => 'jan']);

        $this->signIn('jan', UserFactory::DEFAULT_PASSWORD);

        $this->assertLoginFailed();
    }

    private function signIn(string $username, string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', ['_username' => $username, '_password' => $password]);
    }

    private function assertLoginFailed(): void
    {
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextSame('[role="alert"]', 'Invalid credentials.');
    }
}
