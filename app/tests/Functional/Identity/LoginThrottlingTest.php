<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Factory\UserFactory;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LoginThrottlingTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $rateLimiterCache = self::getContainer()->get('cache.rate_limiter');
        self::assertInstanceOf(CacheItemPoolInterface::class, $rateLimiterCache);
        $rateLimiterCache->clear();
    }

    public function testSixthAttemptIsBlockedEvenWithValidPassword(): void
    {
        UserFactory::createOne(['username' => 'jan']);
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $this->signIn('jan', 'wrong-password');
        }

        $this->signIn('jan', UserFactory::DEFAULT_PASSWORD);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Too many failed login attempts');
    }

    private function signIn(string $username, string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', ['_username' => $username, '_password' => $password]);
    }
}
