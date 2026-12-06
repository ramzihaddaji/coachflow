<?php

declare(strict_types=1);

namespace App\Exercise\Repository;

use App\Exercise\Entity\ExerciseCategory;
use App\Identity\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<ExerciseCategory>
 */
class ExerciseCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExerciseCategory::class);
    }

    /**
     * @return list<ExerciseCategory>
     */
    public function findAllOwnedBy(User $coach): array
    {
        /** @var list<ExerciseCategory> */
        return $this->createQueryBuilder('c')
            ->andWhere('c.coach = :coach')
            ->setParameter('coach', $coach)
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneOwnedBy(Uuid $id, User $coach): ?ExerciseCategory
    {
        /** @var ExerciseCategory|null */
        return $this->createQueryBuilder('c')
            ->andWhere('c.id = :id')
            ->andWhere('c.coach = :coach')
            ->setParameter('id', $id)
            ->setParameter('coach', $coach)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function existsByNameOwnedBy(string $name, User $coach, ?Uuid $excludeId = null): bool
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.coach = :coach')
            ->andWhere('LOWER(c.name) = LOWER(:name)')
            ->setParameter('coach', $coach)
            ->setParameter('name', trim($name));

        if (null !== $excludeId) {
            $qb->andWhere('c.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
