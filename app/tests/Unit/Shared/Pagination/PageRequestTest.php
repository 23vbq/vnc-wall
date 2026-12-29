<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Pagination;

use App\Shared\Pagination\PageRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class PageRequestTest extends TestCase
{
    public function testReadsPageFromQuery(): void
    {
        $request = new Request(['page' => '3']);

        $pageRequest = PageRequest::fromQuery($request->query);

        self::assertSame(3, $pageRequest->page);
        self::assertSame(25, $pageRequest->perPage);
    }

    public function testPageSizeIsSetByCallerAndNotByQuery(): void
    {
        $request = new Request(['page' => '3', 'perPage' => '100']);

        $pageRequest = PageRequest::fromQuery($request->query, perPage: 50);

        self::assertSame(3, $pageRequest->page);
        self::assertSame(50, $pageRequest->perPage);
    }

    public function testStartsFromFirstPageWhenPageIsMissing(): void
    {
        $request = new Request();

        $pageRequest = PageRequest::fromQuery($request->query);

        self::assertSame(1, $pageRequest->page);
    }

    public function testFallsBackToFirstPageWhenPageIsNotANumber(): void
    {
        $request = new Request(['page' => 'abc']);

        $pageRequest = PageRequest::fromQuery($request->query);

        self::assertSame(1, $pageRequest->page);
    }

    public function testFallsBackToFirstPageWhenPageIsBelowOne(): void
    {
        $request = new Request(['page' => '0']);

        $pageRequest = PageRequest::fromQuery($request->query);

        self::assertSame(1, $pageRequest->page);
    }

    public function testLimitsPageSoThatOffsetDoesNotOverflow(): void
    {
        $request = new Request(['page' => (string) \PHP_INT_MAX]);

        $window = PageRequest::fromQuery($request->query)->toWindow();

        self::assertSame(PageRequest::MAX_PAGE, $window->getPageNumber());
    }

    public function testConvertsToWindow(): void
    {
        $pageRequest = new PageRequest(page: 3, perPage: 10);

        $window = $pageRequest->toWindow();

        self::assertSame(20, $window->getFirstResult());
        self::assertSame(10, $window->getMaxResults());
    }
}
