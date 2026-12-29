<?php

declare(strict_types=1);

namespace App\Tests\Functional\Dashboard;

use App\Tests\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DashboardTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testDashboardIsRenderedInApplicationLayout(): void
    {
        $user = UserFactory::createOne(['username' => 'jan', 'email' => 'jan@example.com']);
        $this->client->loginUser($user);

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Dashboard');
        self::assertSelectorTextSame('nav a[aria-current="page"][href="/"]', 'Dashboard');
        self::assertSelectorTextContains('aside', 'jan@example.com');
    }
}
