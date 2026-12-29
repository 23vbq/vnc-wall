<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

#[WithHttpStatus(Response::HTTP_NOT_FOUND)]
final class PageOutOfRangeException extends \OutOfRangeException
{
    public function __construct(
        public readonly int $lastPage,
    ) {
        parent::__construct(\sprintf('The requested page does not exist, the last page is %d.', $lastPage));
    }
}
