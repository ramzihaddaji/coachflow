<?php

declare(strict_types=1);

namespace App\Member\Repository;

use App\Identity\Entity\User;
use App\Member\Dto\MemberListQuery;
use App\Member\Entity\MemberProfile;
use App\Member\Enum\MemberStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

final readonly class MemberProfileRepository
{
    private const SORTS = [
        'lastName' => 'm.lastName',
        'firstName' => 'm.firstName',
        'joinedAt' => 'm.joinedAt',
        'createdAt' => 'm.createdAt',
    ];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function findOneOwnedBy(Uuid $id, User $coach): ?MemberProfile
    {
        $member = $this->entityManager->createQueryBuilder()
            ->select('m')
            ->from(MemberProfile::class, 'm')
            ->where('m.id = :id')
            ->andWhere('m.coach = :coach')
            ->setParameter('id', $id, UuidType::NAME)
            ->setParameter('coach', $coach)
            ->getQuery()
            ->getOneOrNullResult();

        return $member instanceof MemberProfile ? $member : null;
    }

    /**
     * @return array{0: list<MemberProfile>, 1: int}
     */
    public function search(User $coach, MemberListQuery $query): array
    {
        $qb = $this->filteredQuery($coach, $query);

        $total = (int) (clone $qb)->select('COUNT(m.id)')->getQuery()->getSingleScalarResult();

        /** @var list<MemberProfile> $items */
        $items = $qb
            ->orderBy(self::SORTS[$query->sort] ?? 'm.lastName', 'desc' === $query->order ? 'DESC' : 'ASC')
            ->addOrderBy('m.id', 'ASC')
            ->setFirstResult(($query->page - 1) * $query->perPage)
            ->setMaxResults($query->perPage)
            ->getQuery()
            ->getResult();

        return [$items, $total];
    }

    public function phoneExists(User $coach, string $phone, ?Uuid $excludeId = null): bool
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('COUNT(m.id)')
            ->from(MemberProfile::class, 'm')
            ->where('m.coach = :coach')
            ->andWhere('m.phone = :phone')
            ->setParameter('coach', $coach)
            ->setParameter('phone', $phone);

        if (null !== $excludeId) {
            $qb->andWhere('m.id != :excludeId')->setParameter('excludeId', $excludeId, UuidType::NAME);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    private function filteredQuery(User $coach, MemberListQuery $query): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('m')
            ->from(MemberProfile::class, 'm')
            ->where('m.coach = :coach')
            ->setParameter('coach', $coach);

        if ('ALL' !== $query->status) {
            $qb->andWhere('m.status = :status')->setParameter('status', MemberStatus::from($query->status));
        }

        $term = null === $query->q ? '' : trim(str_replace(['%', '_', '\\'], '', $query->q));
        if ('' !== $term) {
            $qb->andWhere($qb->expr()->orX(
                'LOWER(m.firstName) LIKE :q',
                'LOWER(m.lastName) LIKE :q',
            ))->setParameter('q', '%'.mb_strtolower($term).'%');
        }

        return $qb;
    }
}