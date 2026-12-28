<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Pagination;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use App\Shared\Pagination\PageOutOfRangeException;
use App\Shared\Pagination\PageRequest;
use App\Shared\Pagination\Paginator;
use App\Tests\Factory\UserFactory;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PaginatorTest extends KernelTestCase
{
    private Paginator $paginator;

    protected function setUp(): void
    {
        $this->paginator = new Paginator();
    }

    public function testSplitsQueryResultIntoPages(): void
    {
        UserFactory::createOne(['username' => 'anna']);
        UserFactory::createOne(['username' => 'jan']);
        UserFactory::createOne(['username' => 'zofia']);

        $firstPage = $this->paginator->paginate($this->usersByUsername(), new PageRequest(page: 1, perPage: 2));
        $secondPage = $this->paginator->paginate($this->usersByUsername(), new PageRequest(page: 2, perPage: 2));

        self::assertSame(['anna', 'jan'], $this->usernames($firstPage->getItems()));
        self::assertSame(['zofia'], $this->usernames($secondPage->getItems()));
        self::assertSame(3, $firstPage->getTotalCount());
        self::assertSame(2, $firstPage->getPageCount());
    }

    public function testPageAfterLastOneIsRejected(): void
    {
        UserFactory::createMany(3);
        $this->expectExceptionObject(new PageOutOfRangeException(lastPage: 2));

        $this->paginator->paginate($this->usersByUsername(), new PageRequest(page: 3, perPage: 2));
    }

    public function testFirstPageOfEmptyResultIsAccepted(): void
    {
        $page = $this->paginator->paginate($this->usersByUsername(), new PageRequest());

        self::assertSame([], $page->getItems());
        self::assertSame(1, $page->getPageCount());
    }

    private function usersByUsername(): QueryBuilder
    {
        return self::getContainer()->get(UserRepository::class)->createQueryBuilder('user')->orderBy('user.username');
    }

    /**
     * @param array<User> $users
     *
     * @return list<string>
     */
    private function usernames(array $users): array
    {
        return array_values(array_map(static fn (User $user): string => $user->getUsername(), $users));
    }
}
