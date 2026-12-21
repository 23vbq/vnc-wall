<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Identity\Entity\User;
use App\Identity\Enum\Role;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public const string DEFAULT_PASSWORD = 'password';

    public function __construct(
        private readonly PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {
        parent::__construct();
    }

    public static function class(): string
    {
        return User::class;
    }

    public function disabled(): static
    {
        return $this->with(['enabled' => false]);
    }

    public function withRoles(Role ...$roles): static
    {
        return $this->with(['roles' => $roles]);
    }

    protected function defaults(): array
    {
        return [
            'username' => self::faker()->unique()->userName(),
            'email' => self::faker()->unique()->safeEmail(),
            'password' => self::DEFAULT_PASSWORD,
        ];
    }

    protected function initialize(): static
    {
        return $this->afterInstantiate(function (User $user): void {
            $user->setPassword($this->passwordHasherFactory->getPasswordHasher(User::class)->hash($user->getPassword()));
        });
    }
}
