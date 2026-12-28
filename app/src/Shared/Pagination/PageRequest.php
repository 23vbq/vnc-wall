<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use Doctrine\ORM\Tools\Pagination\Window;
use Symfony\Component\HttpFoundation\InputBag;

final readonly class PageRequest
{
    public const int DEFAULT_PER_PAGE = 25;
    public const int MAX_PAGE = 1_000_000;

    /**
     * @param int<1, max> $page
     * @param int<1, max> $perPage
     */
    public function __construct(
        public int $page = 1,
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {
    }

    /**
     * @param InputBag<string> $query
     * @param int<1, max>      $perPage
     */
    public static function fromQuery(InputBag $query, int $perPage = self::DEFAULT_PER_PAGE): self
    {
        $page = $query->filter('page', 1, \FILTER_VALIDATE_INT, [
            'flags' => \FILTER_NULL_ON_FAILURE,
            'options' => ['min_range' => 1],
        ]);

        return new self(min($page ?? 1, self::MAX_PAGE), $perPage);
    }

    public function toWindow(): Window
    {
        return Window::fromPageNumberAndSize($this->page, $this->perPage);
    }
}
