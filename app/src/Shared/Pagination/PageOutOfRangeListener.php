<?php

declare(strict_types=1);

namespace App\Shared\Pagination;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener(priority: 10)]
final readonly class PageOutOfRangeListener
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof PageOutOfRangeException) {
            return;
        }

        $request = $event->getRequest();
        $parameters = array_merge(
            $request->query->all(),
            $request->attributes->all('_route_params'),
            ['page' => $exception->lastPage],
        );

        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate($request->attributes->getString('_route'), $parameters),
        ));
    }
}
