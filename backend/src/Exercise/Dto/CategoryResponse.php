<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use App\Exercise\Entity\ExerciseCategory;

final readonly class CategoryResponse
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $description,
        public bool $isActive,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }

    public static function fromEntity(ExerciseCategory $category): self
    {
        return new self(
            id: $category->getId()->toRfc4122(),
            name: $category->getName(),
            description: $category->getDescription(),
            isActive: $category->isActive(),
            createdAt: $category->getCreatedAt()->format(\DateTimeInterface::ATOM),
            updatedAt: $category->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        );
    }
}
