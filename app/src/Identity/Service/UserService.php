<?php

declare(strict_types=1);

namespace App\Identity\Service;

use App\Identity\Dto\UserData;
use App\Identity\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {
    }

    public function create(UserData $data, #[\SensitiveParameter] string $plainPassword): User
    {
        $user = new User($data->username, $data->email, $this->hashPassword($plainPassword));
        $user->setRoles($data->roles);
        $user->setEnabled($data->enabled);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function update(User $user, UserData $data): void
    {
        $user->setUsername($data->username);
        $user->setEmail($data->email);
        $user->setRoles($data->roles);

        $this->entityManager->flush();
    }

    public function enable(User $user): void
    {
        $user->setEnabled(true);

        $this->entityManager->flush();
    }

    public function disable(User $user): void
    {
        $user->setEnabled(false);

        $this->entityManager->flush();
    }

    public function delete(User $user): void
    {
        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $plainPassword): void
    {
        $user->setPassword($this->hashPassword($plainPassword));

        $this->entityManager->flush();
    }

    private function hashPassword(#[\SensitiveParameter] string $plainPassword): string
    {
        return $this->passwordHasherFactory->getPasswordHasher(User::class)->hash($plainPassword);
    }
}
