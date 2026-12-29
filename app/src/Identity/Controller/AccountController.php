<?php

declare(strict_types=1);

namespace App\Identity\Controller;

use App\Identity\Dto\PasswordChangeData;
use App\Identity\Entity\User;
use App\Identity\Form\PasswordChangeType;
use App\Identity\Service\UserService;
use App\Shared\Controller\FrameRequestTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Vbq23\TopLayerBundle\Toast\Toaster;

#[Route(path: '/account')]
final class AccountController extends AbstractController
{
    use FrameRequestTrait;

    #[Route(path: '/password', name: 'app_account_password', methods: ['GET', 'POST'])]
    public function changePassword(
        #[CurrentUser] User $user,
        Request $request,
        UserService $userService,
        Toaster $toaster,
        RateLimiterFactoryInterface $passwordChangeLimiter,
    ): Response {
        if (!$this->isFrameRequest($request, 'account-password')) {
            return $this->redirectToRoute('app_dashboard');
        }

        $data = new PasswordChangeData();
        $form = $this->createForm(PasswordChangeType::class, $data, ['action' => $this->generateUrl('app_account_password')]);
        $limiter = $passwordChangeLimiter->create((string) $user->getId());

        if ($request->isMethod('POST') && !$limiter->consume()->isAccepted()) {
            $form->addError(new FormError('Too many attempts. Try again in a minute.'));

            return $this->render('identity/account/password.html.twig', ['form' => $form], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userService->changePassword($user, (string) $data->newPassword);
            $request->getSession()->migrate(true);
            $limiter->reset();
            $toaster->success('Password changed', 'Your other sessions will be signed out.');

            return $this->render('identity/account/password_success.html.twig');
        }

        return $this->render('identity/account/password.html.twig', ['form' => $form]);
    }
}
