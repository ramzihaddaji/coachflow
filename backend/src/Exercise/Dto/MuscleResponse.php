<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use App\Exercise\Entity\Muscle;

final readonly class MuscleResponse
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }

    public static function fromEntity(Muscle $muscle): self
    {
        return new self(
            id: $muscle->getId()->toRfc4122(),
            name: $muscle->getName(),
        );
    }
}
