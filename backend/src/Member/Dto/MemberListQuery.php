<?php

declare(strict_types=1);

namespace App\Member\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class MemberListQuery
{
    public function __construct(
        #[Assert\Positive]
        public int $page = 1,
        #[Assert\Range(min: 1, max: 100)]
        public int $perPage = 20,
        #[Assert\Choice(choices: ['lastName', 'firstName', 'joinedAt', 'createdAt'])]
        public string $sort = 'lastName',
        #[Assert\Choice(choices: ['asc', 'desc'])]
        public string $order = 'asc',
        #[Assert\Length(max: 100)]
        public ?string $q = null,
        #[Assert\Choice(choices: ['ACTIVE', 'INACTIVE', 'ALL'])]
        public string $status = 'ACTIVE',
    ) {
    }
}