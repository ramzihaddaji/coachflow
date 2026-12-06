<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use App\Exercise\Validator\VideoUrl;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateExerciseRequest
{
    /**
     * @param list<ExerciseMuscleInput> $muscles
     */
    public function __construct(
        #[Assert\NotBlank(message: 'Le nom de l\'exercice est requis.')]
        #[Assert\Length(max: 150, maxMessage: 'Le nom ne peut pas dépasser 150 caractères.')]
        public string $name = '',
        #[Assert\NotBlank(message: 'La catégorie est requise.')]
        #[Assert\Uuid(message: 'Identifiant de catégorie invalide.')]
        public string $categoryId = '',
        #[Assert\NotBlank(message: 'La difficulté est requise.')]
        #[Assert\Choice(choices: ['BEGINNER', 'INTERMEDIATE', 'ADVANCED'], message: 'Difficulté invalide.')]
        public string $difficulty = '',
        #[Assert\Length(max: 2000, maxMessage: 'La description ne peut pas dépasser 2000 caractères.')]
        public ?string $description = null,
        #[Assert\Length(max: 4000, maxMessage: 'Les instructions ne peuvent pas dépasser 4000 caractères.')]
        public ?string $instructions = null,
        #[Assert\Length(max: 500, maxMessage: 'L\'URL vidéo ne peut pas dépasser 500 caractères.')]
        #[VideoUrl]
        public ?string $videoUrl = null,
        #[Assert\Valid]
        public array $muscles = [],
    ) {
    }
}
