<?php

declare(strict_types=1);

namespace App\Member\Dto;

use App\Member\Entity\MemberProfile;

final readonly class MemberResponse
{
    public function __construct(
        public string $id,
        public string $firstName,
        public string $lastName,
        public ?string $phone,
        public ?string $birthDate,
        public string $joinedAt,
        public ?string $notes,
        public string $status,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }

    public static function fromEntity(MemberProfile $m): self
    {
        return new self(
            (string) $m->getId(),
            $m->getFirstName(),
            $m->getLastName(),
            $m->getPhone(),
            $m->getBirthDate()?->format('Y-m-d'),
            $m->getJoinedAt()->format('Y-m-d'),
            $m->getNotes(),
            $m->getStatus()->value,
            // Horodatages enregistrés en UTC : exposés avec le suffixe Z.
            $m->getCreatedAt()->format('Y-m-d\TH:i:s') . 'Z',
            $m->getUpdatedAt()->format('Y-m-d\TH:i:s') . 'Z',
        );
    }
}