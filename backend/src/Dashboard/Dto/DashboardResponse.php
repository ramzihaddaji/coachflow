<?php

declare(strict_types=1);

namespace App\Dashboard\Dto;

final readonly class DashboardResponse
{
    /**
     * @param array{
     *     activeMembers: int,
     *     inactiveMembers: int,
     *     activeExercises: int,
     *     activeCategories: int
     * } $counters
     * @param list<array{
     *     id: string,
     *     firstName: string,
     *     lastName: string,
     *     phone: string,
     *     status: string,
     *     createdAt: string
     * }> $recentMembers
     */
    public function __construct(
        public array $counters,
        public array $recentMembers,
    ) {
    }
}
