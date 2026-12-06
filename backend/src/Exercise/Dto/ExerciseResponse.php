<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use App\Exercise\Entity\Exercise;
use App\Exercise\Entity\ExerciseMuscle;

final readonly class ExerciseResponse
{
    /**
     * @param array{id: string, name: string, isActive: bool} $category
     * @param list<array{muscleId: string, name: string, isPrimary: bool}> $muscles
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $difficulty,
        public ?string $description,
        public ?string $instructions,
        public ?string $videoUrl,
        public bool $isActive,
        public array $category,
        public array $muscles,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }

    public static function fromEntity(Exercise $exercise): self
    {
        $category = $exercise->getCategory();
        $muscles = array_map(
            static fn (ExerciseMuscle $em): array => [
                'muscleId' => $em->getMuscle()->getId()->toRfc4122(),
                'name' => $em->getMuscle()->getName(),
                'isPrimary' => $em->isPrimary(),
            ],
            $exercise->getExerciseMuscles()->toArray(),
        );

        return new self(
            id: $exercise->getId()->toRfc4122(),
            name: $exercise->getName(),
            difficulty: $exercise->getDifficulty()->value,
            description: $exercise->getDescription(),
            instructions: $exercise->getInstructions(),
            videoUrl: $exercise->getVideoUrl(),
            isActive: $exercise->isActive(),
            category: [
                'id' => $category->getId()->toRfc4122(),
                'name' => $category->getName(),
                'isActive' => $category->isActive(),
            ],
            muscles: array_values($muscles),
            createdAt: $exercise->getCreatedAt()->format(\DateTimeInterface::ATOM),
            updatedAt: $exercise->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        );
    }
}
