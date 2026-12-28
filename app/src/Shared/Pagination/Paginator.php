<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\WindowPage;

final readonly class Paginator
{
    /**
     * @return WindowPage<mixed>
     */
    public function paginate(QueryBuilder $query, PageRequest $pageRequest): WindowPage
    {
        return new OffsetPaginator()->paginate($query, $pageRequest->toWindow());
    }
}
