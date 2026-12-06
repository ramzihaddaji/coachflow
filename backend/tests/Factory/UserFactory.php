<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Identity\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public function __construct(
        private readonly ?UserPasswordHasherInterface $passwordHasher = null,
    ) {
        parent::__construct();
    }

    public static function class(): string
    {
        return User::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'email' => self::faker()->unique()->safeEmail(),
            'plainPassword' => 'CoachFlow1234!',
        ];
    }

    protected function initialize(): static
    {
        return $this->instantiateWith(function (array $attributes): User {
            /** @var string $email */
            $email = $attributes['email'];
            /** @var string $plainPassword */
            $plainPassword = $attributes['plainPassword'] ?? 'CoachFlow1234!';

            $user = new User($email);
            $hash = null !== $this->passwordHasher
                ? $this->passwordHasher->hashPassword($user, $plainPassword)
                : password_hash($plainPassword, \PASSWORD_BCRYPT, ['cost' => 4]);
            $user->setPassword($hash);

            return $user;
        });
    }
}
