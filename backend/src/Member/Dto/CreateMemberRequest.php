<?php

declare(strict_types=1);

namespace App\Member\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateMemberRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
        #[Assert\Length(max: 100, maxMessage: '100 caractères maximum.')]
        public string $firstName = '',
        #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
        #[Assert\Length(max: 100, maxMessage: '100 caractères maximum.')]
        public string $lastName = '',
        public ?string $phone = null,
        #[Assert\Date(message: 'Date invalide (format AAAA-MM-JJ).')]
        public ?string $birthDate = null,
        #[Assert\Date(message: 'Date invalide (format AAAA-MM-JJ).')]
        public ?string $joinedAt = null,
        #[Assert\Length(max: 5000, maxMessage: '5000 caractères maximum.')]
        public ?string $notes = null,
        public bool $confirmDuplicate = false,
    ) {
    }
}