<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Pagination;

use App\Shared\Pagination\PageNavigation;
use PHPUnit\Framework\TestCase;

final class PageNavigationTest extends TestCase
{
    private PageNavigation $navigation;

    protected function setUp(): void
    {
        $this->navigation = new PageNavigation();
    }

    public function testSkipsPagesOnBothSidesOfCurrentPage(): void
    {
        $numbers = $this->navigation->pageNumbers(5, 12);

        self::assertSame([1, null, 4, 5, 6, null, 12], $numbers);
    }

    public function testSkipsPagesOnlyAfterFirstPage(): void
    {
        $numbers = $this->navigation->pageNumbers(1, 12);

        self::assertSame([1, 2, null, 12], $numbers);
    }

    public function testSkipsPagesOnlyBeforeLastPage(): void
    {
        $numbers = $this->navigation->pageNumbers(12, 12);

        self::assertSame([1, null, 11, 12], $numbers);
    }

    public function testShowsPageInsteadOfGapWhenOnlyOneWouldBeSkipped(): void
    {
        $numbers = $this->navigation->pageNumbers(4, 7);

        self::assertSame([1, 2, 3, 4, 5, 6, 7], $numbers);
    }

    public function testShowsSinglePage(): void
    {
        $numbers = $this->navigation->pageNumbers(1, 1);

        self::assertSame([1], $numbers);
    }
}
