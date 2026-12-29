<?php

declare(strict_types=1);

namespace App\Tests\Functional\Identity;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use App\Identity\Service\UserService;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final class PasswordChangeTest extends WebTestCase
{
    private const string PATH = '/account/password';
    private const array FRAME = ['HTTP_TURBO_FRAME' => 'account-password'];
    private const string NEW_PASSWORD = 'new-password';

    private KernelBrowser $client;
    private User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->user = UserFactory::createOne(['username' => 'jan']);
    }

    public function testUserChangesPasswordAndStaysSignedIn(): void
    {
        $this->client->loginUser($this->user);

        $this->submitPasswordChange();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('turbo-stream[action="close_dialog"][target="modal-account-password"]');
        self::assertSelectorTextContains('#account-password', 'Password changed');
        self::assertTrue($this->isStoredPassword(self::NEW_PASSWORD));
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function testPreviousSessionIdentifierStopsWorking(): void
    {
        $this->client->loginUser($this->user);
        $cookie = $this->client->getCookieJar()->get('MOCKSESSID');
        self::assertInstanceOf(Cookie::class, $cookie);
        $this->submitPasswordChange();
        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($cookie);

        $this->client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }

    public function testSessionFromBeforePasswordChangeIsSignedOut(): void
    {
        $this->client->loginUser($this->user);
        self::getContainer()->get(UserService::class)->changePassword($this->user, self::NEW_PASSWORD);

        $this->client->request('GET', '/');

        self::assertResponseRedirects('/login');
    }

    public function testIncorrectCurrentPasswordIsRejected(): void
    {
        $this->client->loginUser($this->user);

        $this->submitPasswordChange(currentPassword: 'incorrect');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#account-password', 'The current password is incorrect.');
        self::assertTrue($this->isStoredPassword(UserFactory::DEFAULT_PASSWORD));
    }

    public function testMismatchedRepetitionIsRejected(): void
    {
        $this->client->loginUser($this->user);

        $this->submitPasswordChange(repeatedPassword: 'different-password');

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#account-password', 'The passwords do not match.');
        self::assertTrue($this->isStoredPassword(UserFactory::DEFAULT_PASSWORD));
    }

    public function testInvalidCsrfTokenIsRejected(): void
    {
        $this->client->loginUser($this->user);

        $this->client->request('POST', self::PATH, ['password_change' => [
            'currentPassword' => UserFactory::DEFAULT_PASSWORD,
            'newPassword' => ['first' => self::NEW_PASSWORD, 'second' => self::NEW_PASSWORD],
            '_token' => 'invalid',
        ]], server: self::FRAME);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorTextContains('#account-password', 'The CSRF token is invalid.');
        self::assertTrue($this->isStoredPassword(UserFactory::DEFAULT_PASSWORD));
    }

    public function testFormOpenedOutsideModalRedirectsToDashboard(): void
    {
        $this->client->loginUser($this->user);

        $this->client->request('GET', self::PATH);

        self::assertResponseRedirects('/');
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $server = self::FRAME;

        $this->client->request('GET', self::PATH, server: $server);

        self::assertResponseRedirects('/login');
    }

    private function submitPasswordChange(
        string $currentPassword = UserFactory::DEFAULT_PASSWORD,
        string $repeatedPassword = self::NEW_PASSWORD,
    ): void {
        $this->client->request('GET', self::PATH, server: self::FRAME);
        $this->client->submitForm('Change password', [
            'password_change[currentPassword]' => $currentPassword,
            'password_change[newPassword][first]' => self::NEW_PASSWORD,
            'password_change[newPassword][second]' => $repeatedPassword,
        ], serverParameters: self::FRAME);
    }

    private function isStoredPassword(string $plainPassword): bool
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $user = self::getContainer()->get(UserRepository::class)->findOneBy(['username' => 'jan']);
        $hasher = self::getContainer()->get(PasswordHasherFactoryInterface::class)->getPasswordHasher(User::class);

        return $hasher->verify((string) $user?->getPassword(), $plainPassword);
    }
}
