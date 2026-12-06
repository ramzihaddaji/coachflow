<?php

declare(strict_types=1);

namespace App\Identity\Dto;

use App\Identity\Entity\User;

final readonly class CoachResponse
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public string $id,
        public string $email,
        public array $roles,
    ) {
    }

    public static function fromUser(User $user): self
    {
        return new self(
            id: $user->getId()->toRfc4122(),
            email: $user->getEmail(),
            roles: array_values($user->getRoles()),
        );
    }
}
