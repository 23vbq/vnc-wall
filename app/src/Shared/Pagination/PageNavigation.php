<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use Twig\Attribute\AsTwigFunction;

final readonly class PageNavigation
{
    private const int NEIGHBOURS = 1;

    /**
     * @return list<int|null> page numbers, with null in place of skipped pages
     */
    #[AsTwigFunction('page_numbers')]
    public function pageNumbers(int $currentPage, int $pageCount): array
    {
        $numbers = [];
        $previous = 0;

        for ($page = 1; $page <= $pageCount; ++$page) {
            $isEdge = 1 === $page || $page === $pageCount;

            if (!$isEdge && abs($page - $currentPage) > self::NEIGHBOURS) {
                continue;
            }

            if (2 === $page - $previous) {
                $numbers[] = $page - 1;
            } elseif ($page - $previous > 2) {
                $numbers[] = null;
            }

            $numbers[] = $page;
            $previous = $page;
        }

        return $numbers;
    }
}
