<?php

declare(strict_types=1);

namespace App\Identity\Dto;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['username'], entityClass: User::class, message: 'This username is already taken.', identifierFieldNames: ['id'])]
#[UniqueEntity(fields: ['email'], entityClass: User::class, message: 'This email is already used.', identifierFieldNames: ['id'])]
final class UserData
{
    public ?Uuid $id = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    #[Assert\Regex(pattern: '/^\S(.*\S)?$/Du', message: 'The username cannot start or end with a space.')]
    public string $username = '';

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    /**
     * @var list<Role>
     */
    public array $roles = [];

    public bool $enabled = true;

    public static function fromUser(User $user): self
    {
        $data = new self();
        $data->id = $user->getId();
        $data->username = $user->getUsername();
        $data->email = $user->getEmail();
        $data->roles = array_map(Role::from(...), array_values(array_diff($user->getRoles(), [Role::User->value])));
        $data->enabled = $user->isEnabled();

        return $data;
    }
}
