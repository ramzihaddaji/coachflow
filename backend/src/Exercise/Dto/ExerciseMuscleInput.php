<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ExerciseMuscleInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'L\'identifiant du muscle est requis.')]
        #[Assert\Uuid(message: 'Identifiant de muscle invalide.')]
        public string $muscleId = '',
        public bool $isPrimary = false,
    ) {
    }
}
