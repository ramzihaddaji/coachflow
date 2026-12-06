<?php

declare(strict_types=1);

namespace App\Exercise\Repository;

use App\Exercise\Dto\ExerciseListQuery;
use App\Exercise\Entity\Exercise;
use App\Identity\Entity\User;
use App\Shared\Api\PaginatedResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Exercise>
 */
class ExerciseRepository extends ServiceEntityRepository
{
    private const SORT_MAP = [
        'name' => 'e.name',
        'difficulty' => 'e.difficulty',
        'createdAt' => 'e.createdAt',
        'updatedAt' => 'e.updatedAt',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Exercise::class);
    }

    public function findOneOwnedBy(Uuid $id, User $coach): ?Exercise
    {
        /** @var Exercise|null */
        return $this->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')->addSelect('c')
            ->leftJoin('e.exerciseMuscles', 'em')->addSelect('em')
            ->leftJoin('em.muscle', 'm')->addSelect('m')
            ->andWhere('e.id = :id')
            ->andWhere('e.coach = :coach')
            ->setParameter('id', $id)
            ->setParameter('coach', $coach)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function searchOwnedBy(User $coach, ExerciseListQuery $query): PaginatedResult
    {
        $qb = $this->createQueryBuilder('e')
            ->innerJoin('e.category', 'c')->addSelect('c')
            ->leftJoin('e.exerciseMuscles', 'em')->addSelect('em')
            ->leftJoin('em.muscle', 'm')->addSelect('m')
            ->andWhere('e.coach = :coach')
            ->setParameter('coach', $coach);

        if ('ACTIVE' === $query->status) {
            $qb->andWhere('e.isActive = true');
        } elseif ('INACTIVE' === $query->status) {
            $qb->andWhere('e.isActive = false');
        }

        if (null !== $query->q && '' !== trim($query->q)) {
            $qb->andWhere('LOWER(e.name) LIKE LOWER(:q)')
                ->setParameter('q', '%' . trim($query->q) . '%');
        }

        if (null !== $query->categoryId) {
            $qb->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', Uuid::fromString($query->categoryId));
        }

        if (null !== $query->difficulty) {
            $qb->andWhere('e.difficulty = :difficulty')
                ->setParameter('difficulty', $query->difficulty);
        }

        if (null !== $query->muscleId) {
            $qb->andWhere('EXISTS (SELECT 1 FROM App\Exercise\Entity\ExerciseMuscle emFilter WHERE emFilter.exercise = e AND emFilter.muscle = :muscleId)')
                ->setParameter('muscleId', Uuid::fromString($query->muscleId));
        }

        $sortField = self::SORT_MAP[$query->sort] ?? 'e.name';
        $direction = 'desc' === strtolower($query->order) ? 'DESC' : 'ASC';
        $qb->orderBy($sortField, $direction);

        $perPage = min(100, max(1, $query->perPage));
        $page = max(1, $query->page);
        $qb->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);

        /** @var list<Exercise> $items */
        $items = iterator_to_array($paginator->getIterator());

        return new PaginatedResult(
            items: $items,
            page: $page,
            perPage: $perPage,
            total: $total,
        );
    }
}
