<?php

declare(strict_types=1);

namespace App\Identity\Dto;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['username'], entityClass: User::class, message: 'This username is already taken.')]
#[UniqueEntity(fields: ['email'], entityClass: User::class, message: 'This email is already used.')]
final readonly class CreateUserData
{
    /**
     * @param list<Role> $roles
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 180)]
        public string $username,
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public string $email,
        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: 4096)]
        #[\SensitiveParameter]
        public string $plainPassword,
        #[Assert\Count(min: 1)]
        public array $roles = [Role::Admin],
        public bool $enabled = true,
    ) {
    }
}
