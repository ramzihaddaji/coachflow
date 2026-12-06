<?php

declare(strict_types=1);

namespace App\Member\Service;

use App\Identity\Entity\User;
use App\Member\Dto\CreateMemberRequest;
use App\Member\Dto\MemberListQuery;
use App\Member\Dto\UpdateMemberRequest;
use App\Member\Entity\MemberProfile;
use App\Member\Repository\MemberProfileRepository;
use App\Shared\Api\ApiProblemException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

final readonly class MemberService
{
    private const DUPLICATE_MESSAGE = 'Ce numéro est déjà utilisé par une autre fiche. Renvoyez confirmDuplicate: true pour confirmer.';

    public function __construct(
        private MemberProfileRepository $repository,
        private PhoneNormalizer $phoneNormalizer,
        private ClockInterface $clock,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array{0: list<MemberProfile>, 1: int}
     */
    public function list(User $coach, MemberListQuery $query): array
    {
        return $this->repository->search($coach, $query);
    }

    public function getOwned(Uuid $id, User $coach): MemberProfile
    {
        $member = $this->repository->findOneOwnedBy($id, $coach);
        if (null === $member) {
            throw ApiProblemException::notFound('Adhérent introuvable.');
        }

        return $member;
    }

    public function create(User $coach, CreateMemberRequest $dto): MemberProfile
    {
        $phone = $this->phoneNormalizer->normalize($dto->phone);
        if (null !== $phone && !$dto->confirmDuplicate && $this->repository->phoneExists($coach, $phone)) {
            throw ApiProblemException::conflict('DUPLICATE_PHONE', self::DUPLICATE_MESSAGE);
        }

        $rawJoinedAt = $dto->joinedAt;
        $joinedAt = (null === $rawJoinedAt || '' === $rawJoinedAt)
            ? \DateTimeImmutable::createFromInterface($this->clock->now())->setTime(0, 0)
            : $this->parseDate($rawJoinedAt, 'joinedAt');

        $member = new MemberProfile($coach, $dto->firstName, $dto->lastName, $joinedAt);
        $member->setPhone($phone);
        $member->setBirthDate($this->parseOptionalDate($dto->birthDate, 'birthDate'));
        $member->setNotes($this->nullIfBlank($dto->notes));

        $this->entityManager->persist($member);
        $this->entityManager->flush();

        return $member;
    }

    public function update(MemberProfile $member, UpdateMemberRequest $dto): MemberProfile
    {
        if (null !== $dto->firstName) {
            $member->setFirstName($this->requireNonBlank($dto->firstName, 'firstName'));
        }
        if (null !== $dto->lastName) {
            $member->setLastName($this->requireNonBlank($dto->lastName, 'lastName'));
        }
        if (null !== $dto->phone) {
            $phone = $this->phoneNormalizer->normalize($dto->phone);
            if (null !== $phone
                && $phone !== $member->getPhone()
                && !$dto->confirmDuplicate
                && $this->repository->phoneExists($member->getCoach(), $phone, $member->getId())
            ) {
                throw ApiProblemException::conflict('DUPLICATE_PHONE', self::DUPLICATE_MESSAGE);
            }
            $member->setPhone($phone);
        }
        if (null !== $dto->birthDate) {
            $member->setBirthDate($this->parseOptionalDate($dto->birthDate, 'birthDate'));
        }
        if (null !== $dto->joinedAt) {
            $member->setJoinedAt($this->parseDate($dto->joinedAt, 'joinedAt'));
        }
        if (null !== $dto->notes) {
            $member->setNotes($this->nullIfBlank($dto->notes));
        }

        $this->entityManager->flush();

        return $member;
    }

    public function deactivate(MemberProfile $member): MemberProfile
    {
        $member->deactivate();
        $this->entityManager->flush();

        return $member;
    }

    public function activate(MemberProfile $member): MemberProfile
    {
        $member->activate();
        $this->entityManager->flush();

        return $member;
    }

    private function parseDate(string $value, string $field): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (false === $date) {
            throw $this->validationError($field, 'Date invalide (format AAAA-MM-JJ).');
        }

        return $date;
    }

    private function parseOptionalDate(?string $value, string $field): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return $this->parseDate($value, $field);
    }

    private function requireNonBlank(string $value, string $field): string
    {
        $trimmed = trim($value);
        if ('' === $trimmed) {
            throw $this->validationError($field, 'Ce champ ne peut pas être vide.');
        }

        return $trimmed;
    }

    private function nullIfBlank(?string $value): ?string
    {
        if (null === $value || '' === trim($value)) {
            return null;
        }

        return $value;
    }

    private function validationError(string $field, string $message): ApiProblemException
    {
        return new ApiProblemException('VALIDATION_ERROR', 400, 'Données invalides', [
            ['field' => $field, 'message' => $message],
        ]);
    }
}