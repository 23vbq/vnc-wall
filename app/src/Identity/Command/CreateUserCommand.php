<?php

declare(strict_types=1);

namespace App\Identity\Command;

use App\Identity\Dto\CreateUserData;
use App\Identity\Enum\Role;
use App\Identity\Service\UserService;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:user:create', description: 'Create a user')]
final readonly class CreateUserCommand
{
    public function __construct(
        private UserService $userService,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @param list<string> $role
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Login used to sign in')]
        string $username,
        #[Argument(description: 'Email address')]
        string $email,
        #[Option(description: 'Role to grant, repeatable', suggestedValues: [self::class, 'roleValues'])]
        array $role = [Role::Admin->value],
        #[Option(description: 'Create the account disabled')]
        bool $disabled = false,
    ): int {
        $roles = [];
        foreach ($role as $value) {
            $roleCase = Role::tryFrom($value);
            if (null === $roleCase) {
                $io->error(\sprintf('Unknown role "%s". Allowed: %s.', $value, implode(', ', self::roleValues())));

                return Command::INVALID;
            }
            $roles[] = $roleCase;
        }

        $plainPassword = (string) $io->askHidden('Password');
        if ($plainPassword !== $io->askHidden('Repeat password')) {
            $io->error('Passwords do not match.');

            return Command::INVALID;
        }

        $data = new CreateUserData($username, $email, $plainPassword, $roles, !$disabled);

        $violations = $this->validator->validate($data);
        if (\count($violations) > 0) {
            $messages = [];
            foreach ($violations as $violation) {
                $messages[] = \sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage());
            }
            $io->error($messages);

            return Command::INVALID;
        }

        $user = $this->userService->create($data);

        $io->success(\sprintf('User "%s" created.', $user->getUsername()));

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    public static function roleValues(): array
    {
        return array_map(static fn (Role $role): string => $role->value, Role::cases());
    }
}
