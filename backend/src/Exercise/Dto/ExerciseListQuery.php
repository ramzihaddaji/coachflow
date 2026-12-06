<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ExerciseListQuery
{
    public function __construct(
        public ?string $q = null,
        #[Assert\Uuid(message: 'Identifiant de catégorie invalide.')]
        public ?string $categoryId = null,
        #[Assert\Choice(choices: ['BEGINNER', 'INTERMEDIATE', 'ADVANCED'], message: 'Difficulté invalide.')]
        public ?string $difficulty = null,
        #[Assert\Uuid(message: 'Identifiant de muscle invalide.')]
        public ?string $muscleId = null,
        #[Assert\Choice(choices: ['ACTIVE', 'INACTIVE', 'ALL'], message: 'Statut invalide.')]
        public string $status = 'ACTIVE',
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 100, notInRangeMessage: 'perPage doit être compris entre 1 et 100.')]
        public int $perPage = 20,
        #[Assert\Choice(choices: ['name', 'difficulty', 'createdAt', 'updatedAt'], message: 'Champ de tri invalide.')]
        public string $sort = 'name',
        #[Assert\Choice(choices: ['asc', 'desc'], message: 'Ordre de tri invalide.')]
        public string $order = 'asc',
    ) {
    }
}
