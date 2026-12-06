<?php

declare(strict_types=1);

namespace App\Exercise\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateCategoryRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le nom de la catégorie est requis.')]
        #[Assert\Length(max: 100, maxMessage: 'Le nom ne peut pas dépasser 100 caractères.')]
        public string $name = '',
        #[Assert\Length(max: 1000, maxMessage: 'La description ne peut pas dépasser 1000 caractères.')]
        public ?string $description = null,
    ) {
    }
}
