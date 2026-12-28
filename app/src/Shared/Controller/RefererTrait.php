<?php

declare(strict_types=1);

namespace App\Shared\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface;

trait RefererTrait
{
    /**
     * @return non-empty-list<string>
     */
    abstract protected function refererRoutes(): array;

    /**
     * @return array{route: string, params: array<string, mixed>}
     */
    protected function createReferer(Request $request): array
    {
        return [
            'route' => $request->attributes->getString('_route'),
            'params' => array_merge($request->query->all(), $request->attributes->all('_route_params')),
        ];
    }

    /**
     * @param array<string, mixed> $referer
     */
    protected function refererUrl(array $referer): string
    {
        $defaultRoute = $this->refererRoutes()[0];
        $route = $referer['route'] ?? null;
        $params = $referer['params'] ?? [];

        if (!\is_string($route) || !\in_array($route, $this->refererRoutes(), true) || !\is_array($params)) {
            return $this->generateUrl($defaultRoute);
        }

        try {
            return $this->generateUrl($route, $params);
        } catch (ExceptionInterface) {
            return $this->generateUrl($defaultRoute);
        }
    }
}
