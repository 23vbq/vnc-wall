<?php

declare(strict_types=1);

namespace App\Identity\Dto;

use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

final class PasswordChangeData
{
    #[UserPassword(message: 'The current password is incorrect.')]
    public string $currentPassword = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 4096)]
    #[Assert\NotEqualTo(propertyPath: 'currentPassword', message: 'The new password must differ from the current one.')]
    public ?string $newPassword = null;
}
