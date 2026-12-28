<?php

declare(strict_types=1);

namespace App\Identity\Controller;

use App\Identity\Dto\UserData;
use App\Identity\Entity\User;
use App\Identity\Form\UserType;
use App\Identity\Repository\UserRepository;
use App\Identity\Security\UserVoter;
use App\Identity\Service\PasswordGenerator;
use App\Identity\Service\UserService;
use App\Shared\Controller\RefererTrait;
use App\Shared\Form\ConfirmationType;
use App\Shared\Form\DeleteConfirmationType;
use App\Shared\Pagination\PageRequest;
use App\Shared\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Vbq23\TopLayerBundle\Toast\Toaster;

#[Route(path: '/users')]
final class UserController extends AbstractController
{
    use RefererTrait;

    #[Route(path: '', name: 'app_user_index', methods: ['GET'])]
    #[IsGranted(UserVoter::LIST)]
    public function index(Request $request, UserRepository $userRepository, Paginator $paginator): Response
    {
        $page = $paginator->paginate($userRepository->createListQueryBuilder(), PageRequest::fromQuery($request->query));

        return $this->render('identity/user/index.html.twig', [
            'page' => $page,
            'referer' => $this->createReferer($request),
        ]);
    }

    #[Route(path: '/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::CREATE)]
    public function new(Request $request, UserService $userService, PasswordGenerator $passwordGenerator): Response
    {
        if (!$this->isFrameRequest($request, 'user-new')) {
            return $this->redirectToRoute('app_user_index');
        }

        $data = new UserData();
        $form = $this->createForm(UserType::class, $data, ['action' => $this->generateUrl('app_user_new')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $passwordGenerator->generate();
            $user = $userService->create($data, $plainPassword);

            return $this->render('identity/user/new_success.html.twig', [
                'user' => $user,
                'plainPassword' => $plainPassword,
            ]);
        }

        return $this->render('identity/user/form.html.twig', [
            'form' => $form,
            'frame' => 'user-new',
            'submitLabel' => 'Create user',
        ]);
    }

    #[Route(path: '/{id}', name: 'app_user_show', requirements: ['id' => Requirement::UUID], methods: ['GET'])]
    #[IsGranted(UserVoter::VIEW, subject: 'user')]
    public function show(User $user, Request $request): Response
    {
        return $this->render('identity/user/show.html.twig', [
            'user' => $user,
            'referer' => $this->createReferer($request),
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'app_user_edit', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::EDIT, subject: 'user')]
    public function edit(User $user, Request $request, UserService $userService, Toaster $toaster): Response
    {
        $referer = $request->query->all('referer');

        if (!$this->isFrameRequest($request, 'user-edit')) {
            return $this->redirect($this->refererUrl($referer));
        }

        $data = UserData::fromUser($user);
        $form = $this->createForm(UserType::class, $data, [
            'action' => $this->generateUrl('app_user_edit', ['id' => $user->getId(), 'referer' => $referer]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userService->update($user, $data);
            $toaster->success('User updated', \sprintf('%s has been saved.', $user->getUsername()));

            return $this->render('identity/user/action_success.html.twig', [
                'frame' => 'user-edit',
                'dialog' => 'modal-user-edit',
                'refreshFrame' => $user === $this->getUser() ? 'page' : 'view',
                'refreshUrl' => $this->refererUrl($referer),
            ]);
        }

        return $this->render('identity/user/form.html.twig', [
            'form' => $form,
            'frame' => 'user-edit',
            'submitLabel' => 'Save changes',
        ]);
    }

    #[Route(path: '/{id}/reset-password', name: 'app_user_reset_password', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::RESET_PASSWORD, subject: 'user')]
    public function resetPassword(User $user, Request $request, UserService $userService, PasswordGenerator $passwordGenerator): Response
    {
        $referer = $request->query->all('referer');

        if (!$this->isFrameRequest($request, 'user-action')) {
            return $this->redirect($this->refererUrl($referer));
        }

        $form = $this->createForm(ConfirmationType::class, null, [
            'action' => $this->generateUrl('app_user_reset_password', ['id' => $user->getId(), 'referer' => $referer]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $passwordGenerator->generate();
            $userService->changePassword($user, $plainPassword);

            return $this->render('identity/user/reset_password_success.html.twig', [
                'user' => $user,
                'plainPassword' => $plainPassword,
            ]);
        }

        return $this->render('identity/user/reset_password.html.twig', ['user' => $user, 'form' => $form]);
    }

    #[Route(path: '/{id}/enable', name: 'app_user_enable', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::ENABLE, subject: 'user')]
    public function enable(User $user, Request $request, UserService $userService, Toaster $toaster): Response
    {
        $referer = $request->query->all('referer');

        if (!$this->isFrameRequest($request, 'user-action')) {
            return $this->redirect($this->refererUrl($referer));
        }

        $form = $this->createForm(ConfirmationType::class, null, [
            'action' => $this->generateUrl('app_user_enable', ['id' => $user->getId(), 'referer' => $referer]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userService->enable($user);
            $toaster->success('User enabled', \sprintf('%s can sign in again.', $user->getUsername()));

            return $this->renderActionSuccess('view', $this->refererUrl($referer));
        }

        return $this->render('identity/user/enable.html.twig', ['user' => $user, 'form' => $form]);
    }

    #[Route(path: '/{id}/disable', name: 'app_user_disable', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::DISABLE, subject: 'user')]
    public function disable(User $user, Request $request, UserService $userService, Toaster $toaster): Response
    {
        $referer = $request->query->all('referer');

        if (!$this->isFrameRequest($request, 'user-action')) {
            return $this->redirect($this->refererUrl($referer));
        }

        $form = $this->createForm(ConfirmationType::class, null, [
            'action' => $this->generateUrl('app_user_disable', ['id' => $user->getId(), 'referer' => $referer]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userService->disable($user);
            $toaster->success('User disabled', \sprintf('%s can no longer sign in.', $user->getUsername()));

            return $this->renderActionSuccess('view', $this->refererUrl($referer));
        }

        return $this->render('identity/user/disable.html.twig', ['user' => $user, 'form' => $form]);
    }

    #[Route(path: '/{id}/delete', name: 'app_user_delete', requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::DELETE, subject: 'user')]
    public function delete(User $user, Request $request, UserService $userService, Toaster $toaster): Response
    {
        $referer = $request->query->all('referer');

        if (!$this->isFrameRequest($request, 'user-action')) {
            return $this->redirect($this->refererUrl($referer));
        }

        $form = $this->createForm(DeleteConfirmationType::class, null, [
            'action' => $this->generateUrl('app_user_delete', ['id' => $user->getId(), 'referer' => $referer]),
            'expected' => $user->getUsername(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userService->delete($user);
            $toaster->success('User deleted', \sprintf('%s has been deleted.', $user->getUsername()));

            if ('app_user_show' === ($referer['route'] ?? null)) {
                return $this->renderActionSuccess('page', $this->generateUrl('app_user_index'));
            }

            return $this->renderActionSuccess('view', $this->refererUrl($referer));
        }

        return $this->render('identity/user/delete.html.twig', ['user' => $user, 'form' => $form]);
    }

    protected function refererRoutes(): array
    {
        return ['app_user_index', 'app_user_show'];
    }

    private function isFrameRequest(Request $request, string $frame): bool
    {
        return $frame === $request->headers->get('Turbo-Frame');
    }

    private function renderActionSuccess(string $refreshFrame, string $refreshUrl): Response
    {
        return $this->render('identity/user/action_success.html.twig', [
            'frame' => 'user-action',
            'dialog' => 'modal-user-action',
            'refreshFrame' => $refreshFrame,
            'refreshUrl' => $refreshUrl,
        ]);
    }
}
