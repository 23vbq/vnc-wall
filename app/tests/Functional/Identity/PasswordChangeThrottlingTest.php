<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Factory\UserFactory;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class PasswordChangeThrottlingTest extends WebTestCase
{
    private const array FRAME = ['HTTP_TURBO_FRAME' => 'account-password'];

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $rateLimiterCache = self::getContainer()->get('cache.rate_limiter');
        self::assertInstanceOf(CacheItemPoolInterface::class, $rateLimiterCache);
        $rateLimiterCache->clear();
        $this->client->loginUser(UserFactory::createOne());
    }

    public function testSixthAttemptIsBlockedEvenWithValidPassword(): void
    {
        for ($attempt = 0; $attempt < 5; ++$attempt) {
            $this->submitPasswordChange('incorrect');
        }

        $this->submitPasswordChange(UserFactory::DEFAULT_PASSWORD);

        self::assertResponseStatusCodeSame(Response::HTTP_TOO_MANY_REQUESTS);
        self::assertSelectorTextContains('#account-password', 'Too many attempts. Try again in a minute.');
    }

    public function testSuccessfulChangeResetsAttempts(): void
    {
        for ($attempt = 0; $attempt < 4; ++$attempt) {
            $this->submitPasswordChange('incorrect');
        }
        $this->submitPasswordChange(UserFactory::DEFAULT_PASSWORD);

        $this->submitPasswordChange('incorrect');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#account-password', 'The current password is incorrect.');
    }

    private function submitPasswordChange(string $currentPassword): void
    {
        $this->client->request('GET', '/account/password', server: self::FRAME);
        $this->client->submitForm('Change password', [
            'password_change[currentPassword]' => $currentPassword,
            'password_change[newPassword][first]' => 'new-password',
            'password_change[newPassword][second]' => 'new-password',
        ], serverParameters: self::FRAME);
    }
}
