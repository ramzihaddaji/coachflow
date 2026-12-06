<?php

declare(strict_types=1);

namespace App\Dashboard\Service;

use App\Dashboard\Dto\DashboardResponse;
use App\Exercise\Entity\Exercise;
use App\Exercise\Entity\ExerciseCategory;
use App\Identity\Entity\User;
use App\Member\Entity\MemberProfile;
use App\Member\Enum\MemberStatus;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DashboardService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function getSummary(User $coach): DashboardResponse
    {
        $activeMembers = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(m.id)')
            ->from(MemberProfile::class, 'm')
            ->andWhere('m.coach = :coach')
            ->andWhere('m.status = :status')
            ->setParameter('coach', $coach)
            ->setParameter('status', MemberStatus::Active)
            ->getQuery()
            ->getSingleScalarResult();

        $inactiveMembers = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(m.id)')
            ->from(MemberProfile::class, 'm')
            ->andWhere('m.coach = :coach')
            ->andWhere('m.status = :status')
            ->setParameter('coach', $coach)
            ->setParameter('status', MemberStatus::Inactive)
            ->getQuery()
            ->getSingleScalarResult();

        $activeExercises = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(e.id)')
            ->from(Exercise::class, 'e')
            ->andWhere('e.coach = :coach')
            ->andWhere('e.isActive = true')
            ->setParameter('coach', $coach)
            ->getQuery()
            ->getSingleScalarResult();

        $activeCategories = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(ExerciseCategory::class, 'c')
            ->andWhere('c.coach = :coach')
            ->andWhere('c.isActive = true')
            ->setParameter('coach', $coach)
            ->getQuery()
            ->getSingleScalarResult();

        /** @var list<MemberProfile> $recent */
        $recent = $this->entityManager->createQueryBuilder()
            ->select('m')
            ->from(MemberProfile::class, 'm')
            ->andWhere('m.coach = :coach')
            ->setParameter('coach', $coach)
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();

        $recentMembers = array_map(
            static fn (MemberProfile $m): array => [
                'id' => $m->getId()->toRfc4122(),
                'firstName' => $m->getFirstName(),
                'lastName' => $m->getLastName(),
                'phone' => $m->getPhone(),
                'status' => $m->getStatus()->value,
                'createdAt' => $m->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ],
            $recent,
        );

        return new DashboardResponse(
            counters: [
                'activeMembers' => $activeMembers,
                'inactiveMembers' => $inactiveMembers,
                'activeExercises' => $activeExercises,
                'activeCategories' => $activeCategories,
            ],
            recentMembers: $recentMembers,
        );
    }
}
