<?php

declare(strict_types=1);

namespace App\Member\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateMemberRequest
{
    public function __construct(
        #[Assert\Length(max: 100, maxMessage: '100 caractères maximum.')]
        public ?string $firstName = null,
        #[Assert\Length(max: 100, maxMessage: '100 caractères maximum.')]
        public ?string $lastName = null,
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