<?php

declare(strict_types=1);

namespace App\Shared\Api;

final readonly class PaginatedResult
{
    /** @param list<mixed> $items */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
    ) {
    }

    public function totalPages(): int
    {
        return max(1, (int) ceil($this->total / max(1, $this->perPage)));
    }
}