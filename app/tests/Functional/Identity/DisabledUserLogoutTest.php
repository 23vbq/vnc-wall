<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DisabledUserLogoutTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testUserDisabledDuringSessionIsSignedOut(): void
    {
        $user = UserFactory::createOne();
        $this->client->loginUser($user);
        $user->setEnabled(false);
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }

    public function testUserStaysSignedOutAfterBeingEnabledAgain(): void
    {
        $user = UserFactory::createOne();
        $this->client->loginUser($user);
        $user->setEnabled(false);
        self::getContainer()->get(EntityManagerInterface::class)->flush();
        $this->client->request('GET', '/');
        $user->setEnabled(true);
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }
}
