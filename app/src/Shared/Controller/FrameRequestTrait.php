<?php

declare(strict_types=1);

namespace App\Shared\Controller;

use Symfony\Component\HttpFoundation\Request;

trait FrameRequestTrait
{
    protected function isFrameRequest(Request $request, string $frame): bool
    {
        return $frame === $request->headers->get('Turbo-Frame');
    }
}
